<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected $commands = [
        //Commands\SitemapUpdate::class,
    ];
    
    protected function schedule(Schedule $schedule): void
    {
        // Os crawlers rodam a cada 30 minutos. A task do Coolify chama
        // `schedule:run` nesse mesmo intervalo (as tarefas diárias usam
        // withoutOverlapping e rodam uma única vez por dia).
        $schedule->command('sitemap:generate')->hourly()->withoutOverlapping();

        foreach ([
            'app:noticiaubatuba',
            'app:noticiacaragua',
            'app:noticiailhabela',
            'app:fundartubatuba',
            'app:novatamoioscreate',
            'app:noticia-pm-s-p-create',
        ] as $crawler) {
            $schedule->command($crawler)->everyThirtyMinutes()->withoutOverlapping();
        }

        // Mantém o mídia kit cacheado: a página nunca espera GA4/Meta Graph.
        $schedule->command('midia-kit:aquecer')->everyThirtyMinutes()->withoutOverlapping();

        $schedule->command('posts:clean-old')->dailyAt('03:00')->withoutOverlapping();
        $schedule->command('posts:purge-deleted')->dailyAt('03:10')->withoutOverlapping();
        $schedule->command('app:clear-logs')->dailyAt('03:20')->withoutOverlapping();
        $schedule->command('cache:clear-thumbs')->dailyAt('03:30')->withoutOverlapping();
        $schedule->command('companies:expirar-planos')->dailyAt('03:40')->withoutOverlapping();
        $schedule->command('companies:renovar-planos')->dailyAt('08:00')->withoutOverlapping();
        $schedule->command('pagbank:conciliar')->everyThirtyMinutes()->withoutOverlapping();
        $schedule->command('boletim:postar')->dailyAt('07:00')->withoutOverlapping();
    }

    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
