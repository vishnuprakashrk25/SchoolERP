<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Services\ErpNotificationService;
use App\Services\PushNotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;
use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event as GoogleEvent;
use Carbon\Carbon;

class EventController extends Controller
{
    /**
     * Helper method to get an authorized Google Client for the user
     */
    private function getGoogleClient($user)
    {
        if (!$user || !$user->google_refresh_token) {
            return null;
        }

        $client = new Client();
        $client->setClientId(config('services.google.client_id'));
        $client->setClientSecret(config('services.google.client_secret'));

        $client->setAccessToken([
            'access_token'  => $user->google_access_token,
            'refresh_token' => $user->google_refresh_token,
            'expires_in'    => $user->google_token_expires_at ? Carbon::parse($user->google_token_expires_at)->diffInSeconds(now()) : 0,
        ]);

        if ($client->isAccessTokenExpired()) {
            $newToken = $client->fetchAccessTokenWithRefreshToken($user->google_refresh_token);
            if (isset($newToken['access_token'])) {
                $user->update([
                    'google_access_token'     => $newToken['access_token'],
                    'google_token_expires_at' => now()->addSeconds($newToken['expires_in'] ?? 3600),
                ]);
            }
        }

        return $client;
    }

    /**
     * Normalize `roles` array (or JSON/comma-separated string) into a clean unique array of role names.
     */
    private function normalizeRolesInput(Request $request): array
    {
        $raw = $request->input('roles', []);
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : explode(',', $raw);
        }

        if (!is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('trim', $raw))));
    }

    /**
     * Check if the authenticated user has Admin or Super Admin privileges.
     */
    private function isAdminUser($user): bool
    {
        if (!$user) {
            return false;
        }
        $userRoles = array_map('strtolower', $user->getRoleNames()->toArray());
        return count(array_intersect($userRoles, ['super-admin', 'super admin', 'admin'])) > 0;
    }

    /**
     * Check if an event is visible to any of the given role names (case-insensitive).
     */
    private function eventMatchesAnyRole(Event $event, array $targetRoles): bool
    {
        $eventRoles = array_map('strtolower', $event->roles ?? []);
        if (in_array('all', $eventRoles, true)) {
            return true;
        }
        $normalizedTargets = array_map('strtolower', $targetRoles);
        return count(array_intersect($eventRoles, $normalizedTargets)) > 0;
    }

    /**
     * @OA\Get(
     *      path="/api/events/roles",
     *      operationId="getEventMasterRoles",
     *      tags={"Dashboard - Events"},
     *      summary="Get selectable roles from the Roles Master for event multi-select",
     *      security={{"sanctum":{}}},
     *      @OA\Response(
     *          response=200,
     *          description="List of roles from master table plus All option",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="data", type="array", @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="teacher")
     *              ))
     *          )
     *      )
     * )
     */
    public function roles()
    {
        $masterRoles = Role::orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($r) => ['id' => $r->id, 'name' => $r->name])
            ->values()
            ->toArray();

        array_unshift($masterRoles, ['id' => 0, 'name' => 'All']);

        return response()->json([
            'success' => true,
            'data'    => $masterRoles,
        ]);
    }

    /**
     * @OA\Get(
     *      path="/api/events",
     *      operationId="getEventsList",
     *      tags={"Dashboard - Events"},
     *      summary="Get list of calendar events (role-based view)",
     *      description="Admins/Super Admins see all events (optionally filtered by ?role=). Non-admin users automatically see only events assigned to their role(s), 'All', or created by them.",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="start", in="query", @OA\Schema(type="string", format="date")),
     *      @OA\Parameter(name="end", in="query", @OA\Schema(type="string", format="date")),
     *      @OA\Parameter(name="role", in="query", description="Optional role filter (comma-separated for multiple)", @OA\Schema(type="string")),
     *      @OA\Response(
     *          response=200,
     *          description="Successful operation",
     *          @OA\JsonContent(
     *              @OA\Property(property="success", type="boolean", example=true),
     *              @OA\Property(property="data", type="array", @OA\Items(type="object"))
     *          )
     *      )
     * )
     */
    public function index(Request $request)
    {
        $start = $request->query('start');
        $end   = $request->query('end');
        $roleFilter = $request->query('role');

        $query = Event::query()->with('user:id,name,email');

        if ($start && $end) {
            $query->where(function ($q) use ($start, $end) {
                $q->whereBetween('start_date', [$start, $end])
                  ->orWhereBetween('end_date', [$start, $end]);
            });
        }

        $events = $query->orderBy('start_date', 'asc')->get();
        $user = auth()->user();
        $isAdmin = $this->isAdminUser($user);

        // 1. Automatic role-based view for non-admin users
        if ($user && !$isAdmin) {
            $userRoles = $user->getRoleNames()->toArray();
            $events = $events->filter(function (Event $event) use ($user, $userRoles) {
                return $event->user_id === $user->id
                    || $this->eventMatchesAnyRole($event, $userRoles);
            })->values();
        }

        // 2. Optional explicit ?role= filter (supports comma-separated roles)
        if ($roleFilter) {
            $filterRoles = array_values(array_filter(array_map('trim', explode(',', $roleFilter))));
            $events = $events->filter(function (Event $event) use ($filterRoles) {
                return $this->eventMatchesAnyRole($event, $filterRoles);
            })->values();
        }

        return response()->json([
            'success' => true,
            'data'    => $events,
        ]);
    }

    /**
     * @OA\Post(
     *      path="/api/events",
     *      operationId="storeEvent",
     *      tags={"Dashboard - Events"},
     *      summary="Store new calendar event (supports multiple roles from Roles Master)",
     *      security={{"sanctum":{}}},
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"title", "start_date", "description", "roles", "location"},
     *              @OA\Property(property="title", type="string", example="Annual Sports Day"),
     *              @OA\Property(property="description", type="string", example="Inter-house athletics meet"),
     *              @OA\Property(property="start_date", type="string", format="date-time", example="2026-12-10T09:00:00Z"),
     *              @OA\Property(property="end_date", type="string", format="date-time", example="2026-12-10T16:00:00Z"),
     *              @OA\Property(property="roles", type="array", @OA\Items(type="string"), example={"student", "teacher"}),
     *              @OA\Property(property="location", type="string", example="School Ground"),
     *              @OA\Property(property="url", type="string", example="https://dev.cyberduce.com"),
     *              @OA\Property(property="color", type="string", example="#4F46E5")
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Successful operation"
     *      )
     * )
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'       => 'required|string|max:255',
            'start_date'  => 'required|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
            'color'       => 'nullable|string|max:20',
            'description' => 'required|string',
            'roles'       => 'required|array|min:1',
            'roles.*'     => 'string|max:100',
            'location'    => 'required|string',
            'url'         => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $rolesArray = $this->normalizeRolesInput($request);
        if (empty($rolesArray)) {
            return response()->json([
                'success' => false,
                'errors'  => ['roles' => ['At least one role must be selected.']]
            ], 422);
        }

        $eventData = $request->except(['roles']);
        $eventData['roles'] = $rolesArray;

        $user = auth()->user();
        if ($user) {
            $eventData['user_id'] = $user->id;
        }

        $event = Event::create($eventData);

        // Sync to Google Calendar if connected
        if ($user && $user->google_refresh_token) {
            try {
                $client = $this->getGoogleClient($user);
                if ($client) {
                    $service = new Calendar($client);
                    $endDate = $request->end_date ?: $request->start_date;

                    $gEvent = new GoogleEvent([
                        'summary'     => $request->title,
                        'location'    => $request->location,
                        'description' => $request->description,
                        'start'       => ['dateTime' => Carbon::parse($request->start_date)->toRfc3339String()],
                        'end'         => ['dateTime' => Carbon::parse($endDate)->toRfc3339String()],
                    ]);

                    $createdGEvent = $service->events->insert('primary', $gEvent);
                    $event->update(['google_event_id' => $createdGEvent->getId()]);
                }
            } catch (\Exception $e) {
                \Log::error('Google Calendar Sync Error (Store): ' . $e->getMessage());
            }
        }

        $this->notifyEvent($event, 'New Event Scheduled', "{$event->title} on " . ($event->start_date?->format('d M Y, h:i A') ?? ''), 'event_created');

        return response()->json([
            'success' => true,
            'message' => 'Event created successfully',
            'data'    => $event
        ], 201);
    }

    /**
     * @OA\Get(
     *      path="/api/events/{id}",
     *      operationId="getEventById",
     *      tags={"Dashboard - Events"},
     *      summary="Get event details",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Successful operation"),
     *      @OA\Response(response=403, description="Forbidden for this role")
     * )
     */
    public function show($id)
    {
        $event = Event::findOrFail($id);
        $user = auth()->user();

        if ($user && !$this->isAdminUser($user)) {
            $userRoles = $user->getRoleNames()->toArray();
            if ($event->user_id !== $user->id && !$this->eventMatchesAnyRole($event, $userRoles)) {
                return response()->json([
                    'success' => false,
                    'message' => 'You do not have permission to view this event.'
                ], 403);
            }
        }

        return response()->json([
            'success' => true,
            'data'    => $event
        ]);
    }

    /**
     * @OA\Put(
     *      path="/api/events/{id}",
     *      operationId="updateEvent",
     *      tags={"Dashboard - Events"},
     *      summary="Update existing calendar event (supports multiple roles)",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\RequestBody(
     *          required=false,
     *          @OA\JsonContent(
     *              @OA\Property(property="title", type="string", example="Annual Day"),
     *              @OA\Property(property="description", type="string", example="Annual day celebration"),
     *              @OA\Property(property="start_date", type="string", format="date-time", example="2026-12-01 09:00:00"),
     *              @OA\Property(property="end_date", type="string", format="date-time", example="2026-12-01 17:00:00"),
     *              @OA\Property(property="roles", type="array", @OA\Items(type="string"), example={"All"}),
     *              @OA\Property(property="location", type="string", example="School Auditorium"),
     *              @OA\Property(property="url", type="string", example="https://example.com/event"),
     *              @OA\Property(property="color", type="string", example="#FF5733")
     *          )
     *      ),
     *      @OA\Response(response=200, description="Successful operation"),
     *      @OA\Response(response=422, description="Validation error"),
     *      @OA\Response(response=404, description="Event not found")
     * )
     */
    public function update(Request $request, $id)
    {
        $event = Event::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'title'       => 'sometimes|string|max:255',
            'start_date'  => 'sometimes|date',
            'end_date'    => 'sometimes|nullable|date|after_or_equal:start_date',
            'color'       => 'sometimes|nullable|string|max:20',
            'description' => 'sometimes|string',
            'roles'       => 'sometimes|array|min:1',
            'roles.*'     => 'string|max:100',
            'location'    => 'sometimes|string',
            'url'         => 'sometimes|nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors'  => $validator->errors()
            ], 422);
        }

        $eventData = $request->except(['roles']);
        if ($request->has('roles')) {
            $rolesArray = $this->normalizeRolesInput($request);
            if (!empty($rolesArray)) {
                $eventData['roles'] = $rolesArray;
            }
        }

        $event->update($eventData);

        // Update in Google Calendar if synced
        $user = auth()->user();
        if ($user && $user->google_refresh_token && $event->google_event_id) {
            try {
                $client = $this->getGoogleClient($user);
                if ($client) {
                    $service = new Calendar($client);
                    $gEvent = $service->events->get('primary', $event->google_event_id);

                    if ($request->has('title'))       $gEvent->setSummary($request->title);
                    if ($request->has('location'))    $gEvent->setLocation($request->location);
                    if ($request->has('description')) $gEvent->setDescription($request->description);
                    if ($request->has('start_date')) {
                        $gEvent->setStart(['dateTime' => Carbon::parse($request->start_date)->toRfc3339String()]);
                    }
                    if ($request->has('end_date') || $request->has('start_date')) {
                        $endDate = $request->end_date ?: $event->end_date;
                        $gEvent->setEnd(['dateTime' => Carbon::parse($endDate)->toRfc3339String()]);
                    }

                    $service->events->update('primary', $event->google_event_id, $gEvent);
                }
            } catch (\Exception $e) {
                \Log::error('Google Calendar Sync Error (Update): ' . $e->getMessage());
            }
        }

        $this->notifyEvent($event->fresh(), 'Event Updated', "{$event->title} has been updated.", 'event_updated');

        return response()->json([
            'success' => true,
            'message' => 'Event updated successfully',
            'data'    => $event->fresh()
        ]);
    }

    /**
     * @OA\Delete(
     *      path="/api/events/{id}",
     *      operationId="deleteEvent",
     *      tags={"Dashboard - Events"},
     *      summary="Delete existing calendar event",
     *      security={{"sanctum":{}}},
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *      @OA\Response(response=200, description="Successful operation")
     * )
     */
    public function destroy($id)
    {
        $event = Event::findOrFail($id);

        // Delete from Google Calendar if synced
        $user = auth()->user();
        if ($user && $user->google_refresh_token && $event->google_event_id) {
            try {
                $client = $this->getGoogleClient($user);
                if ($client) {
                    $service = new Calendar($client);
                    $service->events->delete('primary', $event->google_event_id);
                }
            } catch (\Exception $e) {
                \Log::error('Google Calendar Sync Error (Delete): ' . $e->getMessage());
            }
        }

        $eventSnapshot = clone $event;
        $event->delete();

        $this->notifyEvent($eventSnapshot, 'Event Cancelled', "{$eventSnapshot->title} has been cancelled.", 'event_cancelled');

        return response()->json([
            'success' => true,
            'message' => 'Event deleted successfully'
        ]);
    }

    private function notifyEvent(Event $event, string $title, string $body, string $type): void
    {
        $roles = array_map('strtolower', $event->roles ?? []);
        $data = ['event_id' => $event->id, 'title' => $event->title];

        if (empty($roles) || in_array('all', $roles, true)) {
            try {
                PushNotificationService::sendBroadcast($title, $body, $data, $type, auth()->id());
            } catch (\Throwable $e) {
                \Log::warning('Event broadcast notification failed: ' . $e->getMessage());
            }
            return;
        }

        ErpNotificationService::notifyRoles($event->roles ?? [], $title, $body, $data, $type);
    }
}
