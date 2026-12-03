<?php

namespace App\Services;

use App\Mail\MobileAppReleasePublishedMail;
use App\Models\MobileAppRelease;
use App\Models\User;
use App\Support\MailPublicUrl;
use App\Support\ModuleMail;
use Illuminate\Support\Facades\Log;
use Throwable;

class MobileAppReleaseAnnouncementService
{
    public function queueAnnouncement(MobileAppRelease $release): void
    {
        if (! config('mobile_app.announce_release_by_email', true)) {
            return;
        }

        if ($release->build_number === null || $release->build_number < 1) {
            return;
        }

        $releaseId = $release->id;

        $send = function () use ($releaseId): void {
            $release = MobileAppRelease::query()->find($releaseId);
            if (! $release || ! $release->is_published) {
                return;
            }

            $this->sendForRelease($release);
        };

        if (app()->runningInConsole()) {
            $send();

            return;
        }

        dispatch($send)->afterResponse();
    }

    public function sendForRelease(MobileAppRelease $release): array
    {
        $stats = ['attempted' => 0, 'sent' => 0, 'skipped' => 0, 'failed' => 0];

        if (! ModuleMail::isConfigured(ModuleMail::ICT)) {
            Log::warning('Mobile app release announcement skipped — ICT mail not configured');

            return $stats;
        }

        $platformLabel = $release->platform === MobileAppRelease::PLATFORM_IOS ? 'iOS' : 'Android';
        $downloadPageUrl = MailPublicUrl::to('/mobile-app');
        $primaryDownloadUrl = $this->primaryDownloadUrl($release, $downloadPageUrl);

        User::query()
            ->where('is_active', true)
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->with(['staff', 'student.applicant'])
            ->orderBy('id')
            ->chunkById(100, function ($users) use (
                &$stats,
                $platformLabel,
                $release,
                $downloadPageUrl,
                $primaryDownloadUrl,
            ): void {
                foreach ($users as $user) {
                    if (! $user instanceof User || ! $user->canAccessErp()) {
                        $stats['skipped']++;

                        continue;
                    }

                    $email = strtolower(trim((string) $user->email));
                    if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                        $stats['skipped']++;

                        continue;
                    }

                    $stats['attempted']++;

                    try {
                        $result = ModuleMail::trySend(
                            ModuleMail::ICT,
                            $email,
                            new MobileAppReleasePublishedMail(
                                recipientName: $user->displayName(),
                                platformLabel: $platformLabel,
                                versionLabel: $release->version_label,
                                buildNumber: (int) $release->build_number,
                                downloadPageUrl: $downloadPageUrl,
                                primaryDownloadUrl: $primaryDownloadUrl,
                                releaseNotes: $release->release_notes,
                            )
                        );

                        if ($result['sent']) {
                            $stats['sent']++;
                        } else {
                            $stats['failed']++;
                        }
                    } catch (Throwable $e) {
                        $stats['failed']++;
                        Log::warning('Mobile app release announcement email failed', [
                            'user_id' => $user->id,
                            'email' => $email,
                            'release_id' => $release->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });

        Log::info('Mobile app release announcement completed', [
            'release_id' => $release->id,
            'platform' => $release->platform,
            'version' => $release->version_label,
            'build_number' => $release->build_number,
            ...$stats,
        ]);

        return $stats;
    }

    protected function primaryDownloadUrl(MobileAppRelease $release, string $downloadPageUrl): string
    {
        if ($release->platform === MobileAppRelease::PLATFORM_IOS) {
            $external = trim((string) ($release->external_url ?? ''));
            if ($external !== '' && filter_var($external, FILTER_VALIDATE_URL)) {
                return $external;
            }
        }

        if ($release->platform === MobileAppRelease::PLATFORM_ANDROID && $release->hasDownloadableFile()) {
            return MailPublicUrl::to('/mobile-app/download/android');
        }

        return $downloadPageUrl;
    }
}