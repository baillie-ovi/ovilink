<?php
declare(strict_types=1);

namespace OviLink\Services;

use OviLink\Core\Database;
use OviLink\Core\HttpException;
use OviLink\Core\Mailer;

/**
 * Profile verification ("verified" badge).
 *
 * Two routes to a badge:
 *  1. Domain: connect and verify a custom domain (DNS proof) — automatic.
 *  2. Manual: meet every eligibility rule, submit evidence, an admin approves.
 * A manual badge is revoked automatically if the profile's URL or name change.
 */
final class Verification
{
    public function __construct(private Database $db, private Settings $settings, private Hooks $hooks)
    {
    }

    /** @return array<int, array{key:string,label:string,ok:bool,detail:string}> */
    public function checks(array $profile, array $user): array
    {
        $minDays = $this->settings->int('verification_min_account_days', 7);
        $minLinks = $this->settings->int('verification_min_links', 3);
        $links = (int) $this->db->value("SELECT COUNT(*) FROM blocks WHERE profile_id = ? AND is_enabled = 1 AND type IN ('link','social','featured','product')", [$profile['id']]);
        $ageDays = intdiv(now() - (int) $user['created_at'], 86400);
        $openReports = (int) $this->db->value("SELECT COUNT(*) FROM abuse_reports WHERE profile_id = ? AND status = 'open'", [$profile['id']]);
        $checks = [
            ['key' => 'published', 'label' => 'Profile is published', 'ok' => (bool) $profile['is_published'], 'detail' => 'Visitors must be able to see the page.'],
            ['key' => 'identity', 'label' => 'Photo, name and bio are filled in', 'ok' => $profile['avatar'] && trim((string) $profile['title']) !== '' && mb_strlen(trim((string) $profile['bio'])) >= 10, 'detail' => 'Add a profile photo and a bio of at least 10 characters.'],
            ['key' => 'links', 'label' => "At least $minLinks active links", 'ok' => $links >= $minLinks, 'detail' => "You have $links."],
            ['key' => 'age', 'label' => "Account is at least $minDays days old", 'ok' => $ageDays >= $minDays, 'detail' => "Your account is $ageDays days old."],
            ['key' => 'reports', 'label' => 'No unresolved abuse reports', 'ok' => $openReports === 0, 'detail' => $openReports ? "$openReports open report(s)." : 'All clear.'],
        ];
        if (Mailer::configured()) {
            $checks[] = ['key' => 'email', 'label' => 'Email address confirmed', 'ok' => $user['email_verified_at'] !== null, 'detail' => 'Confirm your email from Account settings.'];
        }
        return $checks;
    }

    public function eligible(array $profile, array $user): bool
    {
        foreach ($this->checks($profile, $user) as $c) {
            if (!$c['ok']) {
                return false;
            }
        }
        return true;
    }

    public function pending(int $profileId): ?array
    {
        return $this->db->one("SELECT * FROM verification_requests WHERE profile_id = ? AND status = 'pending' ORDER BY id DESC", [$profileId]);
    }

    public function latest(int $profileId): ?array
    {
        return $this->db->one('SELECT * FROM verification_requests WHERE profile_id = ? ORDER BY id DESC', [$profileId]);
    }

    public function request(array $profile, array $user, string $evidence): array
    {
        if ($profile['verified_at']) {
            throw new HttpException(422, 'This profile is already verified.');
        }
        if ($this->pending((int) $profile['id'])) {
            throw new HttpException(422, 'A request is already waiting for review.');
        }
        if (!$this->eligible($profile, $user)) {
            throw new HttpException(422, 'This profile does not meet every requirement yet.');
        }
        $evidence = trim($evidence);
        if (mb_strlen($evidence) < 20 || mb_strlen($evidence) > 1000) {
            throw new HttpException(422, '', ['evidence' => 'Explain who you are and link to proof (20–1000 characters).']);
        }
        $id = $this->db->insert('verification_requests', ['profile_id' => $profile['id'], 'evidence' => $evidence, 'status' => 'pending', 'created_at' => now()]);
        return $this->db->one('SELECT * FROM verification_requests WHERE id = ?', [$id]);
    }

    public function decide(int $requestId, bool $approve, array $admin, string $note = ''): void
    {
        $r = $this->db->one('SELECT * FROM verification_requests WHERE id = ?', [$requestId]);
        if (!$r || $r['status'] !== 'pending') {
            throw new HttpException(404, 'Request not found');
        }
        $this->db->transaction(function () use ($r, $approve, $admin, $note) {
            $this->db->update('verification_requests', ['status' => $approve ? 'approved' : 'rejected', 'admin_note' => mb_substr($note, 0, 1000), 'decided_by' => $admin['id'], 'decided_at' => now()], 'id = ?', [$r['id']]);
            if ($approve) {
                $this->db->update('profiles', ['verified_at' => now(), 'verified_kind' => 'manual'], 'id = ?', [$r['profile_id']]);
            }
        });
        $p = $this->db->one('SELECT user_id FROM profiles WHERE id = ?', [$r['profile_id']]);
        $this->hooks->dispatch('verification.changed', ['profile_id' => (int) $r['profile_id'], 'verified' => $approve, 'kind' => 'manual'], $p ? (int) $p['user_id'] : null);
    }

    public function revoke(int $profileId): void
    {
        $this->db->update('profiles', ['verified_at' => null, 'verified_kind' => null], 'id = ?', [$profileId]);
    }
}
