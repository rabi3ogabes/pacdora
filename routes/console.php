<?php

use Illuminate\Support\Facades\Schedule;

// Fresh SEO health check every Monday morning; results appear in Admin → SEO Center.
Schedule::command('seo:audit')->weeklyOn(1, '04:00')->withoutOverlapping();
