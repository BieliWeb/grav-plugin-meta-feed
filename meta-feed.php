<?php
namespace Grav\Plugin;

use Grav\Common\Grav;
use Grav\Common\Plugin;
use Grav\Common\Scheduler\Scheduler;
use Grav\Events\FlexRegisterEvent;
use Twig\TwigFunction;

class MetaFeedPlugin extends Plugin
{
    public const FLEX_TYPE = 'meta-feed-posts';

    public $features = [
        'blueprints' => 0,
    ];

    public static function getSubscribedEvents(): array
    {
        return [
            'onPluginsInitialized'   => [['onPluginsInitialized', 0]],
            'onSchedulerInitialized' => [['onSchedulerInitialized', 0]],
            'onApiMenubarItems'      => [['onApiMenubarItems', 0]],
            'onApiMenubarAction'     => [['onApiMenubarAction', 0]],
            'onApiRegisterRoutes'    => [['onApiRegisterRoutes', 0]],
            FlexRegisterEvent::class => [['onRegisterFlex', 0]],
        ];
    }

    public function onPluginsInitialized(): void
    {
        $this->registerAutoloader();

        if ($this->isAdmin()) {
            return;
        }

        $this->enable([
            'onTwigInitialized'    => ['onTwigInitialized', 0],
            'onTwigTemplatePaths'  => ['onTwigTemplatePaths', 0],
        ]);
    }

    public function onTwigTemplatePaths(): void
    {
        $this->grav['twig']->twig_paths[] = __DIR__ . '/templates';
    }

    public function onRegisterFlex($event): void
    {
        $event->flex->addDirectoryType(self::FLEX_TYPE, 'blueprints://flex-objects/meta-feed-posts.yaml');
    }

    public function onTwigInitialized(): void
    {
        $this->grav['twig']->twig()->addFunction(
            new TwigFunction('meta_feed_posts', [$this, 'getPostsForTwig'])
        );
        $this->grav['twig']->twig()->addFunction(
            new TwigFunction('meta_feed_profile', [$this, 'getProfileForTwig'])
        );
    }

    public function onSchedulerInitialized($event): void
    {
        /** @var Scheduler $scheduler */
        $scheduler = $event['scheduler'];
        $config    = $this->grav['config'];

        $job = $scheduler->addFunction(
            'Grav\Plugin\MetaFeedPlugin::fetchJob',
            [],
            'meta-feed-fetch'
        );
        $job->at($config->get('plugins.meta-feed.fetch_at', '0 * * * *'));
        $job->output('logs/meta-feed-fetch.out');
        $job->backlink('/plugins/meta-feed');

        $job = $scheduler->addFunction(
            'Grav\Plugin\MetaFeedPlugin::refreshTokensJob',
            [],
            'meta-feed-refresh-tokens'
        );
        $job->at($config->get('plugins.meta-feed.refresh_at', '0 5 * * 1'));
        $job->output('logs/meta-feed-refresh-tokens.out');
        $job->backlink('/plugins/meta-feed');
    }

    public function onApiRegisterRoutes($event): void
    {
        $event['routes']->get('/meta-feed/activity', [\Grav\Plugin\MetaFeed\Api\ActivityApiController::class, 'index']);
    }

    /**
     * Register a toolbar button in the admin so posts can be fetched on demand.
     */
    public function onApiMenubarItems($event): void
    {
        $items = $event['items'];

        $items[] = [
            'id'        => 'meta-feed-fetch',
            'plugin'    => 'meta-feed',
            'label'     => 'Fetch Social Posts',
            'icon'      => 'fa-share-alt',
            'action'    => 'fetch',
            'confirm'   => 'Fetch new posts from Instagram and Facebook now?',
            'showLabel' => true,
            'authorize' => ['admin.super', 'admin.' . self::FLEX_TYPE . '.create'],
        ];

        $event['items'] = $items;
    }

    public function onApiMenubarAction($event): void
    {
        if ($event['plugin'] !== 'meta-feed' || $event['action'] !== 'fetch') {
            return;
        }

        self::bootstrap();

        try {
            $result = (new \Grav\Plugin\MetaFeed\PostFetcher($this->grav))->fetchAll();
        } catch (\Exception $e) {
            $event['result'] = [
                'status'  => 'error',
                'message' => 'Fetch failed: ' . $e->getMessage(),
            ];

            return;
        }

        $added  = $result['added'];
        $errors = $result['errors'];

        if ($errors) {
            $event['result'] = [
                'status'  => 'error',
                'message' => sprintf(
                    '%d new post(s) fetched, %d account(s) failed: %s',
                    $added,
                    count($errors),
                    implode('; ', $errors)
                ),
            ];

            return;
        }

        $event['result'] = [
            'status'  => 'success',
            'message' => $added > 0
                ? sprintf('%d new post(s) fetched.', $added)
                : 'No new posts found.',
        ];
    }

    /**
     * Scheduler entry point. Runs in a separate process, so it cannot rely on
     * plugin instance state.
     */
    public static function fetchJob(): void
    {
        $grav = Grav::instance();
        self::bootstrap();
        (new \Grav\Plugin\MetaFeed\PostFetcher($grav))->fetchAll();
    }

    /**
     * Scheduler entry point. See fetchJob().
     */
    public static function refreshTokensJob(): void
    {
        $grav = Grav::instance();
        self::bootstrap();
        (new \Grav\Plugin\MetaFeed\TokenManager($grav))->refreshAll();
    }

    private static function bootstrap(): void
    {
        require_once __DIR__ . '/classes/Autoloader.php';
        \Grav\Plugin\MetaFeed\Autoloader::register();
    }

    public function getPostsForTwig(string $provider = '', int $limit = 0): array
    {
        $flex = $this->grav['flex'] ?? null;
        if (!$flex) {
            return [];
        }

        $directory = $flex->getDirectory(self::FLEX_TYPE);
        if (!$directory) {
            return [];
        }

        $posts = [];
        foreach ($directory->getCollection() as $post) {
            if (!(bool)($post['active'] ?? true)) {
                continue;
            }
            if ($provider !== '' && ($post['provider'] ?? '') !== $provider) {
                continue;
            }
            $posts[] = $post;
        }

        usort($posts, static fn($a, $b) => strcmp(
            (string)($b['published_at'] ?? ''),
            (string)($a['published_at'] ?? '')
        ));

        return $limit > 0 ? array_slice($posts, 0, $limit) : $posts;
    }

    public function getProfileForTwig(string $provider = '', string $pageId = ''): ?array
    {
        return (new \Grav\Plugin\MetaFeed\ProfileStore($this->grav))->find($provider, $pageId);
    }

    private function registerAutoloader(): void
    {
        self::bootstrap();
    }
}
