<?php

namespace App\Livewire\Account;

use App\Livewire\Concerns\WithFormFeedback;
use App\Livewire\Concerns\WithPhotos;
use App\Models\Media;
use App\Models\User;
use App\Support\Accounts;
use App\Support\Audit;
use App\Support\Photos;
use App\Support\PushDevices;
use App\Support\SignIn;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Validator;
use Livewire\Component;
use Throwable;

/**
 * AUTH-04 · حسابي (US-003), for every role, from the avatar menu (and the WH bar).
 * Shows the name, phone, role and branch to read only (edited in SET-02). The user changes:
 * - the profile photo (field 1, CMP-06 with one photo): saved at once with S-001, deleted after C-003;
 * - the password: «تغيير كلمة المرور» opens AUTH-03 in its «change» mode (route auth03change);
 * - «إشعارات المتصفح» (field 2): the browser asks for its permission and this device is registered (S-001, E-960);
 * - «تثبيت التطبيق على الهاتف» (#4): in the browser only (public/js/dania-account.js);
 * - «تسجيل الخروج من كل الأجهزة» after C-950: every session ends, «تذكرني» included, then AUTH-01.
 * Photo changes and the sign-out of all devices write an audit line.
 */
class AccountPage extends Component
{
    use WithFormFeedback;
    use WithPhotos {
        WithPhotos::addPhoto as private queuePhoto;
        WithPhotos::removePhoto as private unqueuePhoto;
    }

    private const FIELD = 'avatar';

    public function mount(): void
    {
        $this->loadPhotos(self::FIELD, $this->user(), User::AVATAR);
    }

    /**
     * After each upload: a photo that breaks the rules shows E-010 to E-013 and the old photo stays;
     * a good one is saved at once (AUTH-04 #2).
     */
    public function addPhoto(string $field, int $max = 1): void
    {
        // the type and size come first, so a wrong file always gets its own message (E-010, E-011)
        $v = Validator::make(['photo' => $this->photoUpload], ['photo' => Photos::rules()], Photos::messages('photo'));
        if ($v->fails()) {
            $this->photoUpload = null;
            $this->toast($v->errors()->first('photo'), 'e');

            return;
        }

        $before = count($this->photos[self::FIELD] ?? []);
        $this->queuePhoto(self::FIELD, 1);
        if (count($this->photos[self::FIELD] ?? []) > $before) {
            $this->storePhoto();
        }
    }

    /** «×» on the photo, after C-003 in the browser: deleted at once. */
    public function removePhoto(string $field, int $index): void
    {
        if (! isset($this->photos[self::FIELD][$index])) {
            return;
        }

        $this->unqueuePhoto(self::FIELD, $index);
        $this->storePhoto();
    }

    /** «إشعارات المتصفح» switched on, after the browser allowed it: this device is registered (AUTH-04 #3). */
    public function pushOn(array $subscription): bool
    {
        $ok = PushDevices::register($this->user(), $subscription);
        $ok ? $this->toast(msg('S-001')) : $this->toast(msg('E-900'), 'e');

        return $ok;
    }

    /** «إشعارات المتصفح» switched off: this device only (A-97). */
    public function pushOff(): void
    {
        PushDevices::forgetThis();
        $this->toast(msg('S-001'));
    }

    /** «تسجيل الخروج من كل الأجهزة», after C-950 (AUTH-04 #5). */
    public function signOutEverywhere()
    {
        $user = $this->user();

        Audit::log('logout_all', $user);
        Accounts::endSessions($user); // every device, this one too, and «تذكرني»

        Auth::guard('web')->logout();
        session()->invalidate();
        session()->regenerateToken();

        // on this device it was the user's own choice, so AUTH-01 opens without E-902;
        // on the other devices the next request finds no session and shows E-902 (§7.1)
        Cookie::queue(Cookie::forget(SignIn::WAS_SIGNED_IN_COOKIE));

        return $this->redirectRoute('login');
    }

    private function storePhoto(): void
    {
        $user = $this->user();
        $had = Media::of($user, User::AVATAR)->exists();

        try {
            $this->savePhotos(self::FIELD, $user, User::AVATAR);
        } catch (Throwable $e) {
            report($e);
            $this->removedPhotos = [];
            $this->loadPhotos(self::FIELD, $user, User::AVATAR);
            $this->toast(msg('E-900'), 'e');

            return;
        }

        $has = Media::of($user, User::AVATAR)->exists();
        Audit::log('avatar', $user, [Audit::row('الصورة الشخصية', $had ? 'صورة' : null, $has ? 'صورة جديدة' : null)]);

        $this->toast(msg('S-001'));
        $this->dispatch('dania-avatar', url: $user->avatarUrl(), initial: $user->initial());
    }

    private function user(): User
    {
        return auth()->user();
    }

    public function render()
    {
        return view('livewire.account.page', [
            'user' => $this->user()->load('branch'),
            'pushKey' => PushDevices::publicKey(),
            'pushOn' => PushDevices::current($this->user()) !== null,
        ])
            ->layout('components.layouts.app', ['title' => 'حسابي', 'screen' => 'AUTH-04']);
    }
}
