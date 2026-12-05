<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use App\Models\BusSchedule;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AnnouncementController extends Controller
{
    public const FILTERS = ['all', 'live', 'scheduled', 'draft', 'auto', 'expired'];

    public const CATEGORY_CLASSES = [
        'General'         => 'an-c-grey',
        'Service Update'  => 'an-c-cyan',
        'Schedule Change' => 'an-c-purple',
        'Route Change'    => 'an-c-teal',
        'Emergency'       => 'an-c-red',
    ];

    public const PRIORITY_CLASSES = [
        'Normal'    => 'an-c-grey',
        'Important' => 'an-c-amber',
        'Urgent'    => 'an-c-red',
    ];

    public const STATE_CLASSES = [
        'Live'      => 'an-c-green',
        'Scheduled' => 'an-c-blue',
        'Draft'     => 'an-c-grey',
        'Expired'   => 'an-c-muted',
    ];

    public const AUDIENCE_ICONS = [
        'all'        => 'bi-people',
        'student'    => 'bi-mortarboard',
        'bus_driver' => 'bi-person-badge',
    ];


    /*
    |--------------------------------------------------------------------------
    | INDEX (everything else is in modals)
    |--------------------------------------------------------------------------
    */

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $filter = $request->query('filter', 'all');
        $audience = $request->query('audience');
        $category = $request->query('category');

        if (! in_array($filter, self::FILTERS, true)) {
            $filter = 'all';
        }

        if (! array_key_exists((string) $audience, Announcement::AUDIENCES)) {
            $audience = null;
        }

        if (! in_array($category, Announcement::CATEGORIES, true)) {
            $category = null;
        }

        $query = Announcement::query()->with([
            'targetUser:UserID,UserName',
            'bus:BusID,BusPlateNo',
            'schedule:ScheduleID,Day,StartTime,EndTime',
            'creator:UserID,UserName',
        ]);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('Title', 'like', '%' . $search . '%')
                    ->orWhere('Message', 'like', '%' . $search . '%');
            });
        }

        if ($audience) {
            $query->where('Audience', $audience);
        }

        if ($category) {
            $query->where('Category', $category);
        }

        switch ($filter) {
            case 'live':
                $query->live();
                break;
            case 'scheduled':
                $query->scheduled();
                break;
            case 'draft':
                $query->drafts();
                break;
            case 'auto':
                $query->where('Source', 'Automatic');
                break;
            case 'expired':
                $query->expired();
                break;
        }

        $announcements = $query
            ->orderByDesc('created_at')
            ->orderByDesc('AnnouncementID')
            ->paginate(15)
            ->withQueryString();

        $details = $announcements->getCollection()->mapWithKeys(
            fn (Announcement $a) => [$a->AnnouncementID => $this->present($a)]
        );

        $summary = [
            'all'       => Announcement::count(),
            'live'      => Announcement::live()->count(),
            'scheduled' => Announcement::scheduled()->count(),
            'draft'     => Announcement::drafts()->count(),
            'auto'      => Announcement::where('Source', 'Automatic')->count(),
            'expired'   => Announcement::expired()->count(),
        ];

        $drivers = User::where('UserRole', 'bus_driver')
            ->orderBy('UserName')
            ->get(['UserID', 'UserName', 'AccountStatus']);

        return view('admin.announcements.index', [
            'announcements' => $announcements,
            'details'       => $details,
            'summary'       => $summary,
            'drivers'       => $drivers,
            'search'        => $search,
            'filter'        => $filter,
            'audience'      => $audience,
            'category'      => $category,
            'audiences'     => Announcement::AUDIENCES,
            'categories'    => Announcement::CATEGORIES,
            'priorities'    => Announcement::PRIORITIES,
            'audienceIcons' => self::AUDIENCE_ICONS,
            'classes'       => [
                'category' => self::CATEGORY_CLASSES,
                'priority' => self::PRIORITY_CLASSES,
            ],
            'formOld'       => $this->formOld($request),
        ]);
    }


    /*
    |--------------------------------------------------------------------------
    | STORE (Save as Draft or Publish)
    |--------------------------------------------------------------------------
    */

    public function store(Request $request)
    {
        $data = $this->validated($request, 'addAnnouncement');

        $publish = $request->input('action') === 'publish';

        $data['Source'] = 'Manual';
        $data['CreatedBy'] = auth()->id();
        $data['Status'] = $publish ? 'Published' : 'Draft';

        if ($publish && ! $data['PublishAt']) {
            $data['PublishAt'] = now();
        }

        $announcement = Announcement::create($data);

        return redirect()
            ->route('announcements.index')
            ->with('success', $this->savedMessage($announcement));
    }


    /*
    |--------------------------------------------------------------------------
    | UPDATE (manual and automatic ones can both be edited)
    |--------------------------------------------------------------------------
    */

    public function update(Request $request, $id)
    {
        $announcement = Announcement::findOrFail($id);

        $data = $this->validated($request, 'editAnnouncement');

        $publish = $request->input('action') === 'publish';

        $data['Status'] = $publish ? 'Published' : 'Draft';

        if ($publish && ! $data['PublishAt']) {
            $data['PublishAt'] = now();
        }

        $announcement->update($data);

        return redirect()
            ->back()
            ->with('success', $this->savedMessage($announcement->fresh()));
    }


    /*
    |--------------------------------------------------------------------------
    | PUBLISH / WITHDRAW
    |--------------------------------------------------------------------------
    */

    public function publish($id)
    {
        $announcement = Announcement::findOrFail($id);

        if ($announcement->ExpireAt && $announcement->ExpireAt->lte(now())) {
            return redirect()
                ->back()
                ->with('error', '"' . $announcement->Title . '" has already expired. Edit it and choose a new expiry time (or clear it) to publish it again.');
        }

        if ($announcement->Status === 'Published') {
            return redirect()
                ->back()
                ->with('error', '"' . $announcement->Title . '" is already published.');
        }

        // A planned time in the future is kept (Scheduled); otherwise it goes live now
        if (! $announcement->PublishAt || $announcement->PublishAt->lte(now())) {
            $announcement->PublishAt = now();
        }

        $announcement->Status = 'Published';
        $announcement->save();

        return redirect()
            ->back()
            ->with('success', $this->savedMessage($announcement));
    }


    public function unpublish($id)
    {
        $announcement = Announcement::findOrFail($id);

        if ($announcement->Status !== 'Published') {
            return redirect()
                ->back()
                ->with('error', '"' . $announcement->Title . '" is not published.');
        }

        $announcement->Status = 'Draft';
        $announcement->save();

        return redirect()
            ->back()
            ->with('success', '"' . $announcement->Title . '" was withdrawn and moved back to drafts. Users no longer see it.');
    }


    /*
    |--------------------------------------------------------------------------
    | DESTROY
    |--------------------------------------------------------------------------
    */

    public function destroy($id)
    {
        $announcement = Announcement::findOrFail($id);

        $title = $announcement->Title;

        $announcement->delete();

        return redirect()
            ->back()
            ->with('success', 'Announcement "' . $title . '" deleted.');
    }


    /*
    |--------------------------------------------------------------------------
    | HELPERS
    |--------------------------------------------------------------------------
    */

    /**
     * Shared validation for add and edit. Returns the columns to save.
     */
    protected function validated(Request $request, string $bag): array
    {
        $v = $request->validateWithBag(
            $bag,
            [
                'Title'        => ['required', 'string', 'max:120'],
                'Message'      => ['required', 'string', 'max:1000'],
                'Category'     => ['required', Rule::in(Announcement::CATEGORIES)],
                'Priority'     => ['required', Rule::in(Announcement::PRIORITIES)],
                'Audience'     => ['required', Rule::in(array_keys(Announcement::AUDIENCES))],
                'TargetUserID' => [
                    'nullable',
                    'integer',
                    Rule::exists('users', 'UserID')->where('UserRole', 'bus_driver'),
                ],
                'PublishAt'    => ['nullable', 'date'],
                'ExpireAt'     => ['nullable', 'date'],
                'action'       => ['required', Rule::in(['draft', 'publish'])],
            ],
            [
                'Category.in'         => 'Please choose a category from the list.',
                'Priority.in'         => 'Please choose a priority from the list.',
                'Audience.in'         => 'Please choose who should see this announcement.',
                'TargetUserID.exists' => 'Please choose a bus driver from the list.',
            ],
            [
                'Title'        => 'title',
                'Message'      => 'message',
                'TargetUserID' => 'driver',
                'PublishAt'    => 'publish time',
                'ExpireAt'     => 'expiry time',
            ]
        );

        $publishAt = ! empty($v['PublishAt']) ? Carbon::parse($v['PublishAt']) : null;
        $expireAt = ! empty($v['ExpireAt']) ? Carbon::parse($v['ExpireAt']) : null;

        $errors = [];

        if ($publishAt && $expireAt && $expireAt->lte($publishAt)) {
            $errors['ExpireAt'] = 'The expiry time must be after the publish time.';
        } elseif ($v['action'] === 'publish' && $expireAt && $expireAt->lte(now())) {
            $errors['ExpireAt'] = 'The expiry time has already passed. Choose a later time or leave it empty.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors)->errorBag($bag);
        }

        return [
            'Title'        => trim($v['Title']),
            'Message'      => trim($v['Message']),
            'Category'     => $v['Category'],
            'Priority'     => $v['Priority'],
            'Audience'     => $v['Audience'],
            'TargetUserID' => $v['Audience'] === 'bus_driver' ? ($v['TargetUserID'] ?? null) : null,
            'PublishAt'    => $publishAt,
            'ExpireAt'     => $expireAt,
        ];
    }

    /**
     * Data for the table and the modals.
     */
    protected function present(Announcement $a): array
    {
        $state = $a->state();
        $publish = $a->PublishAt?->format('j M Y, H:i');
        $expire = $a->ExpireAt?->format('j M Y, H:i');

        $note = match ($state) {
            'Live'      => 'Since ' . ($publish ?? $a->created_at?->format('j M Y, H:i')) . ($expire ? ' · until ' . $expire : ''),
            'Scheduled' => 'Starts ' . $publish . ($expire ? ' · until ' . $expire : ''),
            'Expired'   => 'Ended ' . $expire,
            default     => $publish ? 'Planned for ' . $publish : 'Not published yet',
        };

        return [
            'id'            => $a->AnnouncementID,
            'title'         => $a->Title,
            'message'       => $a->Message,
            'excerpt'       => Str::limit($a->Message, 90),
            'category'      => $a->Category,
            'categoryClass' => self::CATEGORY_CLASSES[$a->Category] ?? 'an-c-grey',
            'priority'      => $a->Priority,
            'priorityClass' => self::PRIORITY_CLASSES[$a->Priority] ?? 'an-c-grey',
            'audience'      => $a->Audience,
            'audienceLabel' => Announcement::AUDIENCES[$a->Audience] ?? $a->Audience,
            'audienceIcon'  => self::AUDIENCE_ICONS[$a->Audience] ?? 'bi-people',
            'targetId'      => $a->TargetUserID,
            'targetName'    => $a->targetUser?->UserName,
            'source'        => $a->Source,
            'trigger'       => $a->TriggerKey
                ? (Announcement::TRIGGERS[$a->TriggerKey]['label'] ?? $a->TriggerKey)
                : null,
            'state'         => $state,
            'stateClass'    => self::STATE_CLASSES[$state] ?? 'an-c-grey',
            'stateNote'     => $note,
            'publishAt'     => $a->PublishAt?->format('Y-m-d\TH:i'),
            'expireAt'      => $a->ExpireAt?->format('Y-m-d\TH:i'),
            'publishText'   => $publish,
            'expireText'    => $expire,
            'bus'           => $a->bus?->BusPlateNo,
            'schedule'      => $a->schedule ? $this->label($a->schedule) : null,
            'createdBy'     => $a->Source === 'Automatic'
                ? 'System (automatic)'
                : ($a->creator?->UserName ?? 'Administrator'),
            'createdAt'     => $a->created_at?->format('j M Y, H:i'),
            'updateUrl'     => route('announcements.update', $a->AnnouncementID),
            'deleteUrl'     => route('announcements.destroy', $a->AnnouncementID),
            'publishUrl'    => route('announcements.publish', $a->AnnouncementID),
            'unpublishUrl'  => route('announcements.unpublish', $a->AnnouncementID),
        ];
    }

    protected function savedMessage(Announcement $a): string
    {
        $who = $a->TargetUserID
            ? ($a->targetUser?->UserName ?? 'the selected driver')
            : strtolower(Announcement::AUDIENCES[$a->Audience] ?? 'everyone');

        return match ($a->state()) {
            'Draft'     => '"' . $a->Title . '" saved as a draft. Users cannot see it yet.',
            'Scheduled' => '"' . $a->Title . '" will be shown to ' . $who . ' from ' . $a->PublishAt->format('j M Y, H:i') . '.',
            'Expired'   => '"' . $a->Title . '" saved, but it has already expired.',
            default     => '"' . $a->Title . '" is now live for ' . $who . '.',
        };
    }

    /**
     * Old input for reopening the add/edit modal after a validation error.
     */
    protected function formOld(Request $request): ?array
    {
        $errors = session('errors');

        if (! $errors) {
            return null;
        }

        foreach (['addAnnouncement' => 'add', 'editAnnouncement' => 'edit'] as $bag => $mode) {
            if (! $errors->hasBag($bag) || ! $errors->getBag($bag)->any()) {
                continue;
            }

            $id = $request->old('edit_announcement_id');

            if ($mode === 'edit' && ! $id) {
                return null;
            }

            return [
                'mode'      => $mode,
                'id'        => $id ? (int) $id : null,
                'action'    => $mode === 'edit'
                    ? route('announcements.update', $id)
                    : route('announcements.store'),
                'title'     => $request->old('Title'),
                'message'   => $request->old('Message'),
                'category'  => $request->old('Category'),
                'priority'  => $request->old('Priority'),
                'audience'  => $request->old('Audience'),
                'targetId'  => $request->old('TargetUserID'),
                'publishAt' => $request->old('PublishAt'),
                'expireAt'  => $request->old('ExpireAt'),
                'errors'    => $errors->getBag($bag)->toArray(),
            ];
        }

        return null;
    }

    protected function label(BusSchedule $schedule): string
    {
        return $schedule->Day . ' '
            . ($schedule->StartTime?->format('H:i') ?? '--:--') . '-'
            . ($schedule->EndTime?->format('H:i') ?? '--:--');
    }
}