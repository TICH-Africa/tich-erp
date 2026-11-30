<?php

namespace App\Services;

use App\Models\AcademicProgram;
use App\Models\CurriculumVersion;
use App\Models\Portal\BlogPost;
use App\Models\Portal\CarouselSlide;
use App\Models\Portal\Event;
use App\Models\Portal\ResearchProject;
use App\Services\SiteSettingsService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HomepageService
{
    public function __construct(
        protected ProgramCarouselSyncService $programCarousel,
        protected EventCarouselSyncService $eventCarousel,
        protected SiteSettingsService $settings,
    ) {}

    public function getPayload(): array
    {
        return [
            'carousel' => $this->getCarouselSlides(),
            'programs' => $this->getFeaturedPrograms(),
            'research' => $this->getFeaturedResearch(),
            'events' => $this->getUpcomingEvents(),
            'countdownEvent' => $this->getCountdownEvent(),
            'blogPosts' => $this->getLatestBlogPosts(),
            'intakeBanner' => $this->getIntakeBanner(),
            'tickerMessage' => $this->settings->get('site.ticker_message', ''),
            'usingFallback' => [
                'carousel' => $this->carouselUsesFallback,
                'programs' => $this->programsUseFallback,
                'research' => false,
                'events' => false,
                'blogPosts' => false,
            ],
        ];
    }

    private bool $carouselUsesFallback = false;
    private bool $programsUseFallback = false;

    public function getCarouselSlides(): Collection
    {
        if ($this->tableExists('homepage_carousel_slides')) {
            $slides = CarouselSlide::query()
                ->with(['program:id,program_code', 'event:id,title,slug'])
                ->where('is_active', 1)
                ->orderBy('display_order')
                ->orderBy('id')
                ->get();

            if ($slides->isNotEmpty()) {
                return $this->mergeFeaturedEventSlides(
                    $this->mergeFeaturedProgramSlides(
                        $slides->map(fn ($slide) => $this->mapCarouselSlide($slide))
                    )
                );
            }
        }

        $this->carouselUsesFallback = true;

        return $this->mergeFeaturedEventSlides(
            $this->mergeFeaturedProgramSlides(collect())
        );
    }

    /**
     * @param  Collection<int, object>  $slides
     * @return Collection<int, object>
     */
    private function mergeFeaturedProgramSlides(Collection $slides): Collection
    {
        if (! $this->tableExists('academic_programs') || ! $this->columnExists('academic_programs', 'is_featured_on_homepage')) {
            return $slides->values();
        }

        $linkedProgramIds = CarouselSlide::query()
            ->whereNotNull('program_id')
            ->pluck('program_id')
            ->map(fn ($id) => (int) $id);

        $existingTitles = $slides
            ->pluck('title')
            ->filter()
            ->map(fn ($title) => strtolower(trim((string) $title)))
            ->values()
            ->all();

        $featuredPrograms = AcademicProgram::query()
            ->where('is_featured_on_homepage', 1)
            ->where('status', 'active')
            ->orderBy('homepage_display_order')
            ->get();

        foreach ($featuredPrograms as $program) {
            if ($linkedProgramIds->contains($program->id)) {
                continue;
            }

            $programTitle = strtolower(trim((string) ($program->program_name ?? '')));
            if ($programTitle !== '' && in_array($programTitle, $existingTitles, true)) {
                continue;
            }

            $slides->push($this->programCarousel->mapProgramToSlideObject($program));
        }

        return $slides
            ->sortBy(fn ($slide) => $slide->display_order ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * @param  Collection<int, object>  $slides
     * @return Collection<int, object>
     */
    private function mergeFeaturedEventSlides(Collection $slides): Collection
    {
        if (! $this->tableExists('events') || ! $this->columnExists('events', 'is_featured')) {
            return $slides->values();
        }

        $linkedEventIds = collect();
        if ($this->tableExists('homepage_carousel_slides') && $this->columnExists('homepage_carousel_slides', 'event_id')) {
            $linkedEventIds = CarouselSlide::query()
                ->whereNotNull('event_id')
                ->pluck('event_id')
                ->map(fn ($id) => (int) $id);
        }

        $existingTitles = $slides
            ->pluck('title')
            ->filter()
            ->map(fn ($title) => strtolower(trim((string) $title)))
            ->values()
            ->all();

        $featuredEvents = Event::query()
            ->where('is_featured', 1)
            ->where('is_public', 1)
            ->where(function ($query) {
                $query->whereNull('end_datetime')
                    ->orWhere('end_datetime', '>=', now()->subDay());
            })
            ->orderBy('start_datetime')
            ->get();

        foreach ($featuredEvents as $event) {
            if ($linkedEventIds->contains($event->id)) {
                continue;
            }

            $eventTitle = strtolower(trim((string) ($event->title ?? '')));
            if ($eventTitle !== '' && in_array($eventTitle, $existingTitles, true)) {
                continue;
            }

            $slides->push($this->eventCarousel->mapEventToSlideObject($event));
        }

        return $slides
            ->sortBy(fn ($slide) => $slide->display_order ?? PHP_INT_MAX)
            ->values();
    }

    private function mapCarouselSlide(CarouselSlide $slide): object
    {
        if ($slide->event_id) {
            $eventUrl = $slide->event
                ? route('events.show', ['event' => $slide->event->id])
                : route('events.show', ['event' => $slide->event_id]);

            return (object) [
                'title' => $slide->title,
                'subtitle' => $slide->subtitle,
                'image_path' => $this->mediaUrl($slide->image_path),
                'video_url' => $slide->video_url,
                'cta_label' => 'View event',
                'cta_url' => $eventUrl,
                'view_url' => null,
                'display_order' => (int) $slide->display_order,
            ];
        }

        return (object) [
            'title' => $slide->title,
            'subtitle' => $slide->subtitle,
            'image_path' => $this->mediaUrl($slide->image_path),
            'video_url' => $slide->video_url,
            'cta_label' => $slide->cta_label,
            'cta_url' => $slide->cta_url ? (str_starts_with($slide->cta_url, 'http') ? $slide->cta_url : url($slide->cta_url)) : null,
            'view_url' => $this->programViewUrl($slide->program?->program_code),
            'display_order' => (int) $slide->display_order,
        ];
    }

    private function programViewUrl(?string $programCode): ?string
    {
        if (! $programCode) {
            return null;
        }

        return route('programs.show', $programCode);
    }

    public function getFeaturedPrograms(): Collection
    {
        $limit = 6;

        if ($this->tableExists('academic_programs')) {
            $query = AcademicProgram::query()
                ->with('feeStructure')
                ->where('status', 'active');

            $programs = collect();

            if ($this->columnExists('academic_programs', 'is_featured_on_homepage')) {
                $programs = (clone $query)
                    ->where('is_featured_on_homepage', 1)
                    ->orderBy('homepage_display_order')
                    ->orderBy('id')
                    ->limit($limit)
                    ->get();
            }

            if ($programs->count() < $limit) {
                $excludeIds = $programs->pluck('id')->all();
                $recentQuery = (clone $query)->whereNotIn('id', $excludeIds ?: [0]);

                if ($this->columnExists('academic_programs', 'created_at')) {
                    $recentQuery->orderByDesc('created_at');
                }

                $fillers = $recentQuery
                    ->orderByDesc('id')
                    ->limit($limit - $programs->count())
                    ->get();

                $programs = $programs->concat($fillers)->values();
            }

            if ($programs->isNotEmpty()) {
                return $programs->map(fn ($program) => $this->mapProgram($program));
            }
        }

        $this->programsUseFallback = true;

        return collect();
    }

    public function getIntakeBanner(): ?object
    {
        if (! $this->tableExists('academic_programs') || ! $this->tableExists('curriculum_versions')) {
            return null;
        }

        $hasPublishedIntake = CurriculumVersion::query()
            ->applicationOptions()
            ->where('status', 'published')
            ->whereHas('program', fn ($query) => $query->where('status', 'active'))
            ->exists();

        if (! $hasPublishedIntake) {
            return null;
        }

        return (object) [
            'apply_url' => route('apply.index'),
        ];
    }

    public function getFeaturedResearch(): ?object
    {
        if ($this->tableExists('research_projects')) {
            $project = ResearchProject::query()
                ->published()
                ->where('is_featured', 1)
                ->orderByDesc('created_at')
                ->first()
                ?? ResearchProject::query()->published()->orderByDesc('created_at')->first();

            if ($project) {
                // A study posted before the colour picker still gets the page colour its cover needs.
                $project->syncCoverTone();

                return (object) [
                    'title' => $project->title,
                    'summary' => $project->summary,
                    'status' => $project->statusLabel(),
                    'cover_image_path' => $this->mediaUrl($project->cover_image_path),
                    'page_color' => $project->pageColor(),
                    'page_dark' => $project->backgroundIsDark(),
                    'url' => $project->slug
                        ? route('research.show', $project->slug)
                        : route('research'),
                ];
            }
        }

        return null;
    }

    /**
     * The next public event the office marked Important counts down in the homepage and Events
     * banners. The model owns that rule, so the site and the event forms never disagree about who
     * holds the single countdown.
     */
    public function getCountdownEvent(): ?object
    {
        if (! $this->tableExists('events')) {
            return null;
        }

        $event = Event::countdownHolder();

        return $event ? $this->mapEvent($event) : null;
    }

    public function getUpcomingEvents(int $limit = 6): Collection
    {
        if ($this->tableExists('events')) {
            $events = Event::query()
                ->where('is_public', 1)
                ->where('start_datetime', '>=', now()->subDay())
                ->orderBy('start_datetime')
                ->limit($limit)
                ->get();

            if ($events->isNotEmpty()) {
                return $events->map(fn ($event) => $this->mapEvent($event));
            }
        }

        return collect();
    }

    /**
     * Full public events listing.
     */
    public function getPublicEvents(int $limit = 48): Collection
    {
        if ($this->tableExists('events')) {
            $events = Event::query()
                ->where('is_public', 1)
                ->orderByDesc('start_datetime')
                ->limit($limit)
                ->get();

            if ($events->isNotEmpty()) {
                return $events->map(fn ($event) => $this->mapEvent($event));
            }
        }

        return $this->getUpcomingEvents($limit);
    }

    public function getLatestBlogPosts(int $limit = 3): Collection
    {
        if ($this->tableExists('blog_posts')) {
            $posts = BlogPost::query()
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->orderByDesc('published_at')
                ->limit($limit)
                ->get();

            if ($posts->isNotEmpty()) {
                return $posts->map(fn ($post) => $this->mapBlogPost($post));
            }
        }

        return collect();
    }

    /**
     * Full public blog listing.
     */
    public function getPublishedBlogPosts(int $limit = 48): Collection
    {
        if ($this->tableExists('blog_posts')) {
            $posts = BlogPost::query()
                ->where('status', 'published')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', now())
                ->orderByDesc('published_at')
                ->limit($limit)
                ->get();

            if ($posts->isNotEmpty()) {
                return $posts->map(fn ($post) => $this->mapBlogPost($post));
            }
        }

        return collect();
    }

    public function mapBlogPostForPublic(BlogPost $post): object
    {
        return $this->mapBlogPost($post, true);
    }

    private function mapProgram(AcademicProgram $program): object
    {
        $feeDisplay = $this->resolveProgramFee($program);

        return (object) [
            'program_code' => $program->program_code,
            'program_name' => $program->program_name,
            'program_type' => $program->program_type,
            'regulatory_body' => $program->regulatory_body,
            'duration_months' => $program->duration_months,
            'homepage_tagline' => $program->homepage_tagline ?? null,
            'entry_requirements' => $program->entry_requirements ?? 'See admissions guide for entry requirements.',
            'fee_display' => $feeDisplay,
            'cover_image_url' => $program->coverImageUrl(),
            'apply_url' => route('apply.index', ['program' => $program->program_code]),
            'url' => route('programs.show', $program->program_code),
        ];
    }

    private function resolveProgramFee(AcademicProgram $program): string
    {
        if (! $this->tableExists('fee_structures')) {
            return 'Contact admissions for current fee structure';
        }

        $fee = $program->feeStructure?->total_semester_fee;

        if ($fee) {
            return 'KES '.number_format((float) $fee, 0).' per semester';
        }

        return 'Contact admissions for current fee structure';
    }

    public function mapEventForPublic(Event $event): object
    {
        $event->loadMissing('media');

        return $this->mapEvent($event, true);
    }

    private function mapEvent(Event $event, bool $withMedia = false): object
    {
        $payload = (object) [
            'id' => $event->id,
            'title' => $event->title,
            'subtitle' => $event->subtitle,
            'description' => $event->description,
            'event_type' => $event->event_type,
            'start_datetime' => $event->start_datetime,
            'end_datetime' => $event->end_datetime,
            'formatted_date' => $event->start_datetime?->format('M j, Y'),
            'formatted_time' => $event->start_datetime?->format('g:i A'),
            'formatted_end' => $event->end_datetime?->format('M j, Y · g:i A'),
            'venue' => $event->venue,
            'is_important' => (bool) $event->is_important,
            'cover_image_path' => $this->mediaUrl($event->cover_image_path),
            'cover_image_url' => $this->mediaUrl($event->cover_image_path),
            'registration_url_or_form' => $event->registration_url_or_form
                ? (str_starts_with($event->registration_url_or_form, 'http')
                    ? $event->registration_url_or_form
                    : url($event->registration_url_or_form))
                : null,
            'url' => route('events.show', ['event' => $event->slug ?: $event->id]),
            'slug' => $event->slug,
        ];

        if ($withMedia) {
            $payload->media = $event->media->map(fn ($media) => (object) [
                'id' => $media->id,
                'url' => $media->url(),
                'type' => $media->file_type,
                'caption' => $media->caption,
            ])->values();
        }

        return $payload;
    }

    private function mapBlogPost(BlogPost $post, bool $withBody = false): object
    {
        $payload = [
            'title' => $post->title,
            'subtitle' => $post->subtitle,
            'slug' => $post->slug,
            'excerpt' => $post->excerpt,
            'published_at' => $post->published_at,
            'created_at' => $post->created_at,
            'updated_at' => $post->updated_at,
            'formatted_date' => $post->published_at?->format('M j, Y'),
            'reading_time_minutes' => $post->reading_time_minutes,
            'featured_image_path' => $this->mediaUrl($post->featured_image_path),
            'seo_meta_title' => $post->seo_meta_title,
            'seo_meta_description' => $post->seo_meta_description,
            'url' => route('blog.show', $post->slug),
        ];

        if ($withBody) {
            $payload['body'] = $post->body;
        }

        return (object) $payload;
    }

    private function mediaUrl(?string $path): ?string
    {
        return \App\Support\PublicAsset::media($path);
    }

    private function tableExists(string $table): bool
    {
        try {
            return Schema::hasTable($table);
        } catch (\Throwable) {
            return false;
        }
    }

    private function columnExists(string $table, string $column): bool
    {
        try {
            return Schema::hasColumn($table, $column);
        } catch (\Throwable) {
            return false;
        }
    }
}
