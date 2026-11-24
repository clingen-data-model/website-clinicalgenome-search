<?php

namespace App\Http\Controllers;

use App\Panel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Preview / Rebuild buttons on /panels: re-read gpm-general-events from Kafka
 * starting at a given offset, processing only this panel's / group's messages
 * (php artisan query:gpm gpm-general-events --from-offset=N --affiliation-id=AFFILIATION_ID).
 */
class GpmRebuildController extends Controller
{
    public function preview(Request $request, Panel $panel)
    {
        return $this->run($request, $panel, true);
    }

    public function rebuild(Request $request, Panel $panel)
    {
        return $this->run($request, $panel, false);
    }

    protected function run(Request $request, Panel $panel, bool $dryRun)
    {
        if (empty($panel->affiliate_id)) {
            return redirect()->route('panels.index')
                ->with('rebuild_error', "{$panel->name} has no affiliation ID, so it cannot be rebuilt.");
        }

        $offset = $request->input('from_offset');
        if (!is_numeric($offset) || (int) $offset < 0) {
            return redirect()->route('panels.index')
                ->with('rebuild_error', "Enter a starting offset (0 or more) to rebuild {$panel->name}.");
        }
        $offset = (int) $offset;

        // Reading a long stretch of the topic can outlast the default web
        // request time limit.
        @set_time_limit(0);

        $options = [
            'topic'         => 'gpm-general-events',
            '--from-offset' => $offset,
            '--affiliation-id' => $panel->affiliate_id,
        ];
        if ($dryRun) {
            $options['--dry-run'] = true;
        }

        try {
            $exitCode = Artisan::call('query:gpm', $options);
            $output = Artisan::output();
        } catch (\Throwable $e) {
            $exitCode = 1;
            $output = get_class($e) . ': ' . $e->getMessage();
        }

        return redirect()->route('panels.index')->with('rebuild_result', [
            'panel_id'    => $panel->id,
            'name'        => $panel->name,
            'from_offset' => $offset,
            'dry_run'     => $dryRun,
            'ok'          => $exitCode === 0,
            'output'      => $output,
        ]);
    }
}
