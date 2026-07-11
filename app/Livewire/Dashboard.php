<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\Secret;
use App\Services\AuditLog as Audit;
use App\Services\QrCode;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Authenticated dashboard (spec: dashboard / Slice 4).
 *
 * Shows overview cards (active / expired / downloads / views) for the
 * authenticated owner, plus a per-secret list with copy-link, QR, delete and
 * revoke actions.
 *
 * Ownership is enforced structurally: every query is scoped through
 * `Auth::user()->secrets()`, so a user can never see or act on another
 * owner's secrets (see DashboardTest authorization cases).
 *
 * DEVIATION (documented): the spec text says "count of secret_views with event
 * downloaded/viewed", but `secret_views` has no `event` column in this schema
 * (only `audit_logs` carries `event`). Downloads and Views are therefore
 * counted from `audit_logs` keyed by the owner's secret ids. Same semantics,
 * correct against the real schema.
 */
#[Layout('layouts.app')]
class Dashboard extends Component
{
    /** Secret id whose QR is currently shown in the modal (null = closed). */
    public ?string $qrSecretId = null;

    /**
     * The owner's secrets, newest first, with files preloaded so the type
     * column ("File" vs "Text") and status derive without N+1 queries.
     */
    public function getSecretsProperty()
    {
        return Auth::user()
            ->secrets()
            ->with('files')
            ->latest()
            ->get();
    }

    public function getActiveCountProperty(): int
    {
        return Auth::user()->secrets()->active()->count();
    }

    public function getExpiredCountProperty(): int
    {
        return Auth::user()->secrets()->expired()->count();
    }

    /**
     * Downloads = audit_logs rows with event 'downloaded' for the owner's
     * secrets. (See class doc for the schema-reconciliation note.)
     */
    public function getDownloadsCountProperty(): int
    {
        return AuditLog::query()
            ->where('event', 'downloaded')
            ->whereIn('secret_id', Auth::user()->secrets()->pluck('id'))
            ->count();
    }

    public function getViewsCountProperty(): int
    {
        return AuditLog::query()
            ->where('event', 'viewed')
            ->whereIn('secret_id', Auth::user()->secrets()->pluck('id'))
            ->count();
    }

    /**
     * SVG QR for the currently selected secret. Encodes the share PATH only;
     * the #key fragment is client-held (see QrCode service note). Null when no
     * modal is open.
     */
    public function getQrSvgProperty(): ?string
    {
        if ($this->qrSecretId === null) {
            return null;
        }

        $secret = Auth::user()->secrets()->find($this->qrSecretId);
        if ($secret === null) {
            return null;
        }

        return QrCode::svg(url('/s/'.$secret->getKey()));
    }

    public function showQr(string $id): void
    {
        $this->qrSecretId = $id;
    }

    public function closeQr(): void
    {
        $this->qrSecretId = null;
    }

    /**
     * Manual delete, owner-scoped (mirrors SecretController@destroy but from
     * the authenticated Livewire context so no extra CSRF form is needed).
     */
    public function delete(string $id): void
    {
        $secret = Auth::user()->secrets()->findOrFail($id);
        $secret->delete();
        Audit::record('deleted', $secret, request(), Auth::id());
    }

    /**
     * MVP revocation == manual delete. True link revocation (invalidating a
     * share URL without destroying the ciphertext) is FUTURE scope — see
     * SETUP.md Slice 4. For now Revoke and Delete are the same action.
     */
    public function revoke(string $id): void
    {
        $this->delete($id);
    }

    /**
     * Human-readable status badge for a row.
     *   Expired  - expiration window passed
     *   Viewed   - has been viewed at least once (incl. burn_after_read consumed)
     *   Active   - not expired and no views yet
     * Deleted rows are purged and therefore never listed.
     */
    public function statusFor(Secret $secret): string
    {
        if ($secret->isExpired()) {
            return 'Expired';
        }

        if ($secret->current_views > 0) {
            return 'Viewed';
        }

        return 'Active';
    }

    public function render(): View
    {
        return view('livewire.dashboard', [
            'activeCount' => $this->activeCount,
            'expiredCount' => $this->expiredCount,
            'downloadsCount' => $this->downloadsCount,
            'viewsCount' => $this->viewsCount,
            'secrets' => $this->secrets,
            'qrSvg' => $this->qrSvg,
        ]);
    }
}
