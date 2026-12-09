<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Gene;
use App\Stream;
use App\Activity;

class TestVersions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'test:versions {arg}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test the latest version file from Tristan';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        echo "Updating Curation Event Activity ...";

         $arg = $this->argument('arg');

		switch ($arg)
        {
            case 'initialize':
                $this->init();
                break;
            case 'file':
                $this->process_file();
                break;
            case 'ace':
                $this->ace();
                break;
        }

        echo "DONE\n";

    }


    protected function process_file()
    {
         echo "Updating Activity from test file ...";

		try {

            $handle = fopen(base_path() . '/data/all-curation-events-sample.ndjson', "r");


		} catch (\Exception $e) {

			echo "\n(E001) Error retrieving search data\n";
			return 0;

		}

        Activity::query()->truncate();

        while (($line = fgets($handle)) !== false)
        {
            $object = (object) ['payload' => $line];
            Activity::parser($object);
        }

		fclose($handle);

        echo "DONE\n";
    }


    protected function ace()
    {
         $this->call('query:kafka', ['topic' =>  'all-curation-events']);
    }


    protected function init()
    {
        // All Curation Events
        Stream::updateOrCreate(['name' => 'all-curation-events'],
                             ['type' => Stream::TYPE_KAFKA,
                              'description' => "All Curation Events Kafka Stream",
                              'endpoint' => "pkc-4yyd6.us-east1.gcp.confluent.cloud:9092",
                              'username' => "Q4ETZGBLRVHD6AJN",
                              'password' => "3sdymsRmzglXFnb3OM+uc0xY1faxW5iAb+7AtRijfa5qhriNl1sugXZ7P3Sgqca0",
                              'topic' => "all-curation-events",
                              'offset' => 0,
                              'parser' => "\App\Activity::parser",
                              'finish' => "\App\Activity::finish",
                              'status' => Stream::STATUS_ACTIVE]);
    }
}
