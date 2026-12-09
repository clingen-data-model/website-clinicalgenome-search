<?php

namespace App;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

use Uuid;
use Str;

use App\Traits\Display;

use Carbon\Carbon;
use ReturnTypeWillChange;

/**
 *
 * @category   Model
 * @package    Search
 * @author     P. Weller <pweller1@geisinger.edu>
 * @copyright  2020 Geisinger
 * @license    http://www.php.net/license/3_01.txt  PHP License 3.01
 * @version    Release: @package_version@
 * @link       http://pear.php.net/package/PackageName
 * @see        NetOther, Net_Sample::Net_Sample()
 * @since      Class available since Release 1.0.0
 *
 * */
class Activity extends Model
{
    use HasFactory;
    use SoftDeletes;
    use Display;

    /**
     * Map the json attributes to associative arrays.
     *
     * @var array
     */
    protected $casts = [
        'workflow' => 'array',
        'references' => 'array',
        'affiliation' => 'array',
        'version' => 'array',
        'changes' => 'array',
        'notes' => 'array',
        'urls' => 'array',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'ident', 'type', 'subtype', 'source', 'source_uuid', 'alternate_uuid',
        'workflow', 'workflow->unpublish_date', 'activity', 'activity_string', 'references', 'affiliation',
        'version', 'changes', 'notes', 'urls', 'status'
    ];

    /**
     * Non-persistent storage model attributes.
     *
     * @var array
     */
    protected $appends = [];

    public const TYPE_NONE = 0;
    public const TYPE_PUBLISH = 1;
    public const TYPE_UNPUBLISH = 2;
    public const TYPE_RETRACT = 3;

    public const SUBTYPE_NONE = 0;
    public const SUBTYPE_CURATION = 1;
    public const SUBTYPE_TEST = 2;

    public const ACTIVITY_NONE = 0;
    public const ACTIVITY_VALIDITY = 1;
    public const ACTIVITY_DOSAGE = 2;
    public const ACTIVITY_VARIANT = 3;
    public const ACTIVITY_ACTIONABILITY = 4;

    /*
    * Type strings for display methods
    *
    * */
    protected $type_strings = [
        0 => 'Unknown',
        1 => "Publish",
        2 => "Unpublish",
        3 => "Retract",
        9 => 'Deleted'
    ];

    public const STATUS_INITIALIZED = 0;
    public const STATUS_ACTIVE = 1;
    public const STATUS_ARCHIVE = 2;
    public const STATUS_UNPUBLISH = 3;
    public const STATUS_RETRACT = 4;

    /*
    * Status strings for display methods
    *
    * */
    protected $status_strings = [
        0 => 'Initialized',
        9 => 'Deleted'
    ];


    /*
    * Reason code descriptions
    *
    * */
   /*
    * Reason code descriptions
    *
    * */
    protected $reason_strings = [
        'NEW_CURATION' => 'The first time a classification is published for this record.',
        'RECURATION_NEW_EVIDENCE' => 'New evidence was evaluated since this classification was last published.',
        'RECURATION_COMMUNITY_REQUEST' => 'The curation was reevaluated at the request of a user (either internal or external to ClinGen).',
        'RECURATION_ERROR_SCORE_CLASS' => 'An error resulted in incorrect scoring and/or classification, prompting reevaluation.',
        'RECURATION_TIMING' => 'A specific amount of time has passed (per recuration guidance), requiring reevaluation of the last approved version.',
        'RECURATION_DISCREP_RESOLUTION' => 'A conflict with another group (e.g. ClinVar submitters for VCEPs, GenCC submitters for GCEPs) prompted reevaluation.',
        'RECURATION_FRAMEWORK' => 'The curation was reevaluated to be consistent with a newer version of the cuation framework (e.g. SOP, specification, etc.).',
        'ADMIN_UPDATE_DISEASE_NAME' => 'There was an update to the disease term that does not change the overall scope of the original curation (e.g. MONDO updates).',
        'ADMIN_UPDATE_ERROR_CLASS' => 'This category includes administrative changes that do not change the overall classification and do not require review by the group, such as typo corrections, the addition of clarifying language to free text fields, adding contributors, etc.',
        'ADMIN_UPDATE_SCHEMA_CHANGE' => 'The curation is republished because of a topic schema change.',
        'ADMIN_UPDATE_TYPE_FORMAT' => '',
        'ADMIN_UPDATE_SYSTEM_ERROR' => 'The curation is republished because of a system error.',
        'ADMIN_UPDATE_OTHER' => 'The curation is republished due to a systematic issue not captured by the existing codes.',
        // additional fields added per 8/2025 call
        'SYSTEM_RECURATION_GENEGRAPH_CALCULATED' => 'The system has detected a significant classification and/or date change and has registered this as a recuration.',
        'SYSTEM_MINOR_GENEGRAPH_CALCULATED' => 'The system has detected a change that does not significantly impact the outcome of the curation, (e.g., typographical error correction) and has registered this as a minor version change.',
    ];


    /**
     * Change code descriptions
     * 
     */
    protected $change_strings = [
        'CLASSIFICATION_CHANGE' => 'The classification has changed as a result of this recuration',
        'DISEASE_NAME_CHANGE'=> 'The disease name has changed, however, the ontology ID is still the same',
        'DISEASE_ID_CHANGE' => 'The disease ontology ID has changed for this recuration',
        'GENE_SYMBOL_CHANGE' => 'The gene symbol has changed, however, the HGNC ID is still the same',
        'MOI_CHANGE' => 'The Mode of Inheritance has changed from the previous curation',
        'MECHANISM_OF_DISEASE_CHANGE' => 'Undefined at this time',
        'EXPERT_PANEL_CHANGE' => 'Ownership of the curation has transferred to a new Expert Panel or CDWG',
        'SOP_CHANGE' => 'A new SOP was used for the recuration',
        'OTHER_CHANGE' => 'A code to use where none other applies but the activity feels it is important to note the change.  This should be used sparingly.  If one or more activities has a frequent need, then a new formal change code should be added',
        // additional fields added per 8/2025 call
        'EVIDENCE_ADDED_CHANGE' => 'A new evidence item was added',
        'SUMMARY_TEXT_CHANGE' => 'A minor text change was made in the Summary section',
        'OTHER_TEXT_CHANGE' => 'A minot text change was made in the evidence or other text sections'
    ];


    /**
     * Automatically assign an ident on instantiation
     *
     * @param	array	$attributes
     * @return 	void
     */
    public function __construct(array $attributes = array())
    {
        $this->attributes['ident'] = (string) Uuid::generate(4);
        parent::__construct($attributes);
    }

    /**
     * Query scope by source_uuid
     *
     * @@param	string	$ident
     * @return Illuminate\Database\Eloquent\Collection
     */
    public function scopeSid($query, $id)
    {
        return $query->where('source_uuid', $id);
    }


    /**
     * Query scope by alternate uuid
     *
     * @@param	string	$ident
     * @return Illuminate\Database\Eloquent\Collection
     */
    public function scopeAid($query, $id)
    {
        return $query->where('alternate_uuid', $id);
    }


    /**
     * Query scope by version
     *
     * @@param	string	$ident
     * @return Illuminate\Database\Eloquent\Collection
     */
    public function scopeVersion($query, $version)
    {
        return $query->whereJsonContains('version->internal', $version);
    }


    /**
     * Query scope by published status
     *
     * @@param	string	$ident
     * @return Illuminate\Database\Eloquent\Collection
     */
    public function scopePublished($query)
    {
        return $query->where('type', self::TYPE_PUBLISH);
    }


    /**
     * Query scope by active status
     *
     * @@param	string	$ident
     * @return Illuminate\Database\Eloquent\Collection
     */
    public function scopeDisplayable($query)
    {
        return $query->whereIn('status', [self::STATUS_ACTIVE, self::STATUS_ARCHIVE, self::STATUS_UNPUBLISH]);
    }


    public function display_reason($reason)
    {
        if (empty($reason))
            return '';

        return $this->reason_strings[$reason] ?? '';
    }


    public static function parser($message, $packet = null)
    {
        $record = json_decode($message->payload);

        if (isset($record))
        {
            //echo "...processing " . $record->references->source_uuid . "\n";
        }
        else
        {
            echo "...skipping null record \n";
            return null;
        }

        if ($record->event_subtype == "TEST")
            return;

        switch ($record->event_type)
        {
            case 'PUBLISH':
                $type = self::TYPE_PUBLISH;
                break;
            case 'UNPUBLISH':
                $type = self::TYPE_UNPUBLISH;
                $status = self::STATUS_UNPUBLISH;
                //$record->references->source_uuid = $record->references->alternate_uuid; //handle bug in current validity data
                break;
            case 'RETRACT':
                $type = self::TYPE_RETRACT;
                $status = self::STATUS_RETRACT;
                break;
            default:
                $type = self::TYPE_NONE;
        }

        switch ($record->event_subtype)
        {
            case 'CURATION':
                $subtype = self::SUBTYPE_CURATION;
                break;
            default:
                $subtype = self::SUBTYPE_NONE;
        }


        switch ($record->activity)
        {
            case 'VALIDITY':
                $activity = self::ACTIVITY_VALIDITY;
                $source_prefix = 'CGGV:assertion_';                                 // handle bug in current validity data
                $activity_string = 'GENE_DISEASE_VALIDITY';
                //$alternate = basename($record->references->alternate_uuid);
                $alternate = basename($record->references->additional_properties->gci_snapshot_id);
                //$alternate = substr($alternate, 0, 36);
                //$record->version->reasons = array($record->version->reasons);       // handle bug in current validity data
                break;
            case 'ACTIONABILITY':
                $activity = self::ACTIVITY_ACTIONABILITY;
                $source_prefix = '';
                $activity_string = $record->activity;
                $alternate = basename($record->references->alternate_uuid);
                break;
            case 'DOSAGE':
                $activity = self::ACTIVITY_DOSAGE;
                $source_prefix = '';
                $activity_string = $record->activity;
                $alternate = basename($record->references->alternate_uuid);
                break;
            case 'VARIANT':
                $activity = self::ACTIVITY_VARIANT;
                $source_prefix = '';
                $activity_string = $record->activity;
                $alternate = basename($record->references->alternate_uuid);
                break;
            default:
                $activity = self::ACTIVITY_NONE;
                $source_prefix = '';
                $activity_string = 'UNKNOWN';
                $alternate = basename($record->references->alternate_uuid);
        }

        $iri = $record->references->alternate_uuid ?? null;

        if ($iri === null)
            return;

        // if unpublish, process the affected record now
        if ($type == self::TYPE_UNPUBLISH  || $type == self::TYPE_RETRACT)
        {
            $a = self::sid($source_prefix . basename($record->references->source_uuid))
                            ->version($record->version->internal)
                            ->where('status', self::STATUS_ACTIVE)
                            ->first();
            if ($a !== null)
            {
                $workflow = $a->workflow;
                $workflow['unpublish_date'] = $record->workflow->unpublish_date;
                $a->update(['status' => $status,
                            'workflow' => $workflow]);
            }
            else
                dd($record);
        }
        
        // save old ones to later archive
        $old_activity = self::sid($source_prefix . basename($record->references->source_uuid))
                                ->where('status', self::STATUS_ACTIVE)
                                ->get();

        $record = new Activity([
            'type' => $type,
            'subtype' => $subtype,
            'workflow' => $record->workflow,
            'source' => $record->source,
            'activity' => $activity,
            'activity_string' => $activity_string,
            'source_uuid' => isset($record->references->source_uuid) ? $source_prefix . basename($record->references->source_uuid) : null,
            'alternate_uuid' => $alternate ?? null,
            'references' => $record->references,
            'affiliation' => $record->affiliation,
            'version' => $record->version,
            'changes' => $record->changes ?? [],
            'notes' => $record->notes ?? null,
            'urls' => $record->urls ?? null,
            'status' => self::STATUS_ACTIVE
        ]);

        $record->save();
 
        // archive the older curations
        $old_activity->each(function ($item) {
             $item->update(['status' => Activity::STATUS_ARCHIVE]);
        });
     }
 

    public static function initialize()
    {
        /*$stream = Stream::where('name', 'gene-precuration')->first();

        if ($stream === null)
            return;

        
        $new = new Stream([
            'type' => 1,
            'name' => 'all-curation-events',
            'description' => 'All Curation Events Kafka Stream',
            'endpoint' => $stream->endpoint,
            'username' => $stream->username,
            'password' => $stream->password,
            'topic' => 'all-curation-events',
            'offset' => 0,
            'parser' => 'App\Activity::parser',
            'status' => 1
        ]);

        $new->save();*/

        
        $record = new Activity([
            'type' => self::TYPE_PUBLISH,
            'subtype' => self::SUBTYPE_CURATION,
            'workflow' => [
                'classification_date' => '2022-05-24T07:02:34-05:00',
                'publish_date' => '2024-04-02T07:02:34-05:00',
                'original_publis_date' => '2019-11-19T12:34:02-05:00'
            ],
            'source' => 'GENEGRAPH',
            'source_uuid' => 'CGGV:assertion_375ffa04-a8d9-427e-8948-f913bc8ff68d-2022-05-24T214158',
            'alternate_uuid' => '6e14e6fb-aef7-4c97-9e06-a60e6ffcf64b',
            'activity' => self::ACTIVITY_VALIDITY,
            'activity_string' => 'GENE_DISEASE_VALIDITY',
            'references' => [
                'source_uuid' => 'CGGV:assertion_375ffa04-a8d9-427e-8948-f913bc8ff68d-2022-05-24T214158',
                'dx_location' => 'gene-validity-raw',
                'alternate_uuid' => '6e14e6fb-aef7-4c97-9e06-a60e6ffcf64b',
                'additional_properties' =>  []
            ],
            'affiliation' => [
                'affiliate_id' => '40072',
                'affiliate_name' => 'Retinal Gene Curation Expert Panel'
            ],
            'version' => [
                'display' => '4.0',
                'internal' =>  '4.0.0',
                'reasons' => ['RECURATION_NEW_EVIDENCE'],
                'description' => 'New evidence published in PMID 123456 providing justification for reassessing this gene disease',
                'additional_properties' => []
            ],
            'changes' => [ [
                'change_code' => 'CLASSIFICATION_CHANGE',
                'attribute' =>  'classification',
                'from' => 'Supportive',
                'to' => 'Definitive'
            ]
            ],
            'notes' => [
                'public' => 'Despite the additional evidence, the classification remained the same',
                'private' => 'Although the scores did not change, new evidence was evaluated, thus dictating the new version'
            ],
            'urls' => [
                'source' =>  ''
            ],
            'status' => self::STATUS_ACTIVE
        ]);
        $record->save();

        $record = new Activity([
            'type' => self::TYPE_PUBLISH,
            'subtype' => self::SUBTYPE_CURATION,
            'workflow' => [
                'classification_date' => '2022-05-02T07:02:34-05:00',
                'publish_date' => '2024-04-02T07:02:34-05:00',
                'original_publis_date' => '2019-11-19T12:34:02-05:00'
            ],
            'source' => 'GENEGRAPH',
            'activity' => self::ACTIVITY_VALIDITY,
            'activity_string' => 'GENE_DISEASE_VALIDITY',
            'source_uuid' => 'CGGV:assertion_375ffa04-a8d9-427e-8948-f913bc8ff68d-2022-05-24T214158',
            'alternate_uuid' => '6e14e6fb-aef7-4c97-9e06-a60e6ffcf64b',
            'references' => [
                'source_uuid' => 'CGGV:assertion_375ffa04-a8d9-427e-8948-f913bc8ff68d-2022-05-24T214158',
                'dx_location' => 'gene-validity-raw',
                'alternate_uuid' => '6e14e6fb-aef7-4c97-9e06-a60e6ffcf64b',
                'additional_properties' =>  []
            ],
            'affiliation' => [
                'affiliate_id' => '40072',
                'affiliate_name' => 'Retinal Gene Curation Expert Panel'
            ],
            'version' => [
                'display' => '3.0',
                'internal' =>  '3.0.0',
                'reasons' => ['RECURATION_TIMING'],
                'description' => 'New evidence published in PMID 123456 providing justification for reassessing this gene disease',
                'additional_properties' => []
            ],
            'changes' => [
                [
                'change_code' => 'SOP_CHANGE',
                'attribute' =>  'sop',
                'from' => 'SOP7',
                'to' => 'SOP10'
                ]
            ],
            'notes' => [
                'public' => 'Recuration due to periodic requirement.  The classification remains unchanged.',
                'private' => ''
            ],
            'urls' => [
                'source' =>  ''
            ],
            'status' => self::STATUS_ARCHIVE
        ]);
        $record->save();

        $record = new Activity([
            'type' => self::TYPE_PUBLISH,
            'subtype' => self::SUBTYPE_CURATION,
            'workflow' => [
                'classification_date' => '2022-05-22T07:02:34-05:00',
                'publish_date' => '2024-04-02T07:02:34-05:00',
                'original_publis_date' => '2019-11-19T12:34:02-05:00'
            ],
            'source' => 'GENEGRAPH',
            'activity' => self::ACTIVITY_VALIDITY,
            'activity_string' => 'GENE_DISEASE_VALIDITY',
            'source_uuid' => 'CGGV:assertion_375ffa04-a8d9-427e-8948-f913bc8ff68d-2022-05-24T214158',
            'alternate_uuid' => '6e14e6fb-aef7-4c97-9e06-a60e6ffcf64b',
            'references' => [
                'source_uuid' => 'CGGV:assertion_375ffa04-a8d9-427e-8948-f913bc8ff68d-2022-05-24T214158',
                'dx_location' => 'gene-validity-raw',
                'alternate_uuid' => '6e14e6fb-aef7-4c97-9e06-a60e6ffcf64b',
                'additional_properties' =>  []
            ],
            'affiliation' => [
                'affiliate_id' => '40072',
                'affiliate_name' => 'Retinal Gene Curation Expert Panel'
            ],
            'version' => [
                'display' => '2.0',
                'internal' =>  '2.0.0',
                'reasons' => ['RECURATION_FRAMEWORK'],
                'description' => 'New evidence published in PMID 123456 providing justification for reassessing this gene disease',
                'additional_properties' => []
            ],
            'changes' => [
                [
                'change_code' => 'EXPERT_PANEL_CHANGE',
                'attribute' =>  'affiliate',
                'from' => '',
                'to' => 'Retina'
                ]
            ],
            'notes' => [
                'public' => 'Recurated to SOP8.  Classification is unchanged',
                'private' => ''
            ],
            'urls' => [
                'source' =>  ''
            ],
            'status' => self::STATUS_ARCHIVE
        ]);
        $record->save();

        $record = new Activity([
            'type' => self::TYPE_PUBLISH,
            'subtype' => self::SUBTYPE_CURATION,
            'workflow' => [
                'classification_date' => '2021-12-02T07:02:34-05:00',
                'publish_date' => '2021-09-06T07:02:34-05:00',
                'original_publis_date' => '2019-11-19T12:34:02-05:00'
            ],
            'source' => 'GENEGRAPH',
            'activity' => self::ACTIVITY_VALIDITY,
            'activity_string' => 'GENE_DISEASE_VALIDITY',
            'source_uuid' => 'CGGV:assertion_375ffa04-a8d9-427e-8948-f913bc8ff68d-2022-05-24T214158',
            'alternate_uuid' => '6e14e6fb-aef7-4c97-9e06-a60e6ffcf64b',
            'references' => [
                'source_uuid' => 'CGGV:assertion_375ffa04-a8d9-427e-8948-f913bc8ff68d-2022-05-24T214158',
                'dx_location' => 'gene-validity-raw',
                'alternate_uuid' => '6e14e6fb-aef7-4c97-9e06-a60e6ffcf64b',
                'additional_properties' =>  []
            ],
            'affiliation' => [
                'affiliate_id' => '40072',
                'affiliate_name' => 'Retinal Gene Curation Expert Panel'
            ],
            'version' => [
                'display' => '1.0',
                'internal' =>  '1.0.0',
                'reasons' => ['NEW_CURATION'],
                'description' => '',
                'additional_properties' => []
            ],
            'changes' => [
            ],
            'notes' => [
                'public' => '',
                'private' => ''
            ],
            'urls' => [
                'source' =>  ''
            ],
            'status' => self::STATUS_ARCHIVE
        ]);
        $record->save();
        
    }
}
