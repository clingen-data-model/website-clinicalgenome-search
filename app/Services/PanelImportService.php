<?php

namespace App\Services;
use App\Member;
use App\Panel;
use Carbon\Carbon;

class PanelImportService
{

 public function create($data, $members = null)
{
    $panel = null;
    $expertPanel = data_get($data, 'expert_panel');

    if ($expertPanel) {
        // affiliation_id lives on the group for some events, the expert_panel for others.
        if (!data_get($data, 'affiliation_id') && !data_get($expertPanel, 'affiliation_id')) {
            return null;
        }

        $panel = $this->findOrCreatePanel($data);
        $this->createActivities($panel, $data);
    } else {
        $panel = $this->findOrCreateWorkingGroup($data);
    }

    if ($panel) {
        $this->assignMembers($panel, $members);

        // $data is already the group object (checkpoint passes data.*, other events
        // pass data.group.*), so the parent is at $data['parent'] — NOT 'data.parent'.
        $parent = data_get($data, 'parent');
        if (!is_null($parent)) {
            $this->assignParent($panel, $parent);
        } elseif (is_array($data) && array_key_exists('parent', $data) && !is_null($panel->parent_id)) {
            // parent sent explicitly as null = the group has no parent.
            // (A missing key says nothing, so it leaves parent_id alone.)
            $panel->parent_id = null;
            $panel->save();
        }

        $this->syncAlwaysFields($panel, $data);
    }

    return $panel;
}
    public function update($data, $event = null)
    {
        if ($gpmId = data_get($data, 'group.id')) {
            $panel = Panel::where('gpm_id', $gpmId)->first();
            if (null === $panel) {
                $panel = new Panel();
                if ($affiliationId = data_get($data, 'group.id')) {
                    $panel->affiliation_id = $affiliationId;
                    $panel->gpm_id = $gpmId;
                    $panel->save();
                }
            }
        }
    }

    public function updateEvent($data, $event) {

    }

    public function findOrCreatePanel($data)
    {
        $expertPanel = data_get($data, 'expert_panel');
        // affiliation_id lives on the group for some events and on the expert_panel
        // for others, so check both before giving up.
        if ($affiliateId = data_get($data, 'affiliation_id') ?? data_get($expertPanel, 'affiliation_id')) {
            $panel = Panel::firstOrNew([
                'gpm_id' => $expertPanel['uuid'],
                //'affiliate_id' => $expertPanel['affiliation_id']
            ]);

            $type = data_get($expertPanel, 'type');

            $titleSuffix = '';

            if ($type == 'gcep') {
                $titleSuffix = ' Gene Curation Expert Panel';
                $panel->url_curations = 'https://search.clinicalgenome.org/kb/affiliate/' . $affiliateId;
            } if ($type == 'vcep') {
                $titleSuffix = ' Variant Curation Expert Panel';
                $base_url = "https://erepo.genome.network/evrepo/ui/classifications";
                $params = array(
                   'matchMode' => 'exact',
                   'expertpanel' =>  data_get($expertPanel, 'name')
                );
                $panel->url_erepo = $base_url . '?' . http_build_query($params);
            } else if ($type == 'scvcep') {
                $titleSuffix = ' Somatic Cancer (SC) Variant Curation Expert Panel';
                $base_url = "https://erepo.genome.network/evrepo/ui/classifications";
                $params = array(
                   'matchMode' => 'exact',
                   'expertpanel' =>  data_get($expertPanel, 'name')
                );
                $panel->url_erepo = $base_url . '?' . http_build_query($params);
            }

            $panel->affiliate_id = $affiliateId;
            $panel->affiliate_type = $type;
            $panel->name = data_get($expertPanel, 'name');
            $panel->title_short = data_get($expertPanel, 'short_name') ?? ' ';
            $panel->title = data_get($expertPanel, 'name') . $titleSuffix;
            $panel->summary = data_get($data, 'description');
            $panel->url_cspec = 'https://cspec.genome.network/cspec/ui/svi/affiliation/' . $affiliateId;
            $panel->group_clinvar_org_id = data_get($expertPanel, 'clinvar_org_id');
            $panel->gpm_id = $expertPanel['uuid'];

            if (isset($expertPanel['visibility'])) {
                $panel->is_private = !($expertPanel['visibility'] === 'public');;
            }

            if ($inactiveDate = data_get($expertPanel, 'inactive_date')) {
                $panel->inactive_date = Carbon::parse($inactiveDate)->format('Y-m-d');
                $panel->is_inactive = true;
            }

            if ($iconUrl = data_get($data, 'icon_url')) {
                $panel->icon_url = $iconUrl;
            }

            if ($caption = data_get($data, 'caption')) {
                $panel->caption = $caption;
            }

            //parent_id
            if ($parent = data_get($data, 'parent')) {
                $parentPanel = Panel::firstOrNew([
                    'gpm_id' => $parent['uuid']
                ]);

                if ($parentPanel->exists) {
                    $panel->parent_id = $parentPanel->id;
                } else {
                    //create a new one
                    $parentPanel->name = $parent['name'];
                    $parentPanel->affiliate_type = $parent['type'];
                    $parentPanel->save();

                    $panel->parent_id = $parentPanel->id;
                }
            }

            //if (isset($panel->group_clinvar_org_id)) {}

            $panel->save();


            return $panel;
        }

        //panel will
        return new Panel();
    }

    public function findOrCreateWorkingGroup($data)
    {
        $panel = Panel::firstOrNew([
            'gpm_id' => $data['uuid']
        ]);

        $panel->wg_status = $data['status'];
        $panel->name = $data['name'];
        $panel->title = $data['name'];
        $panel->affiliate_type = $data['type'];

        // Only overwrite fields the payload actually carries. gpm-general-events
        // send the group without icon_url/caption (those come from checkpoints),
        // and data_get() would otherwise null them out on every event.
        $optional = [
            'excerpt' => 'summary',
            'description' => 'description',
            'icon_url' => 'icon_url',
            'caption' => 'caption',
        ];

        foreach ($optional as $key => $column) {
            if (array_key_exists($key, $data)) {
                $panel->{$column} = $data[$key];
            }
        }

        // GPM's affiliation_id maps to the panels.affiliate_id column. Only set it
        // when present — some wg checkpoints omit it and must not wipe an existing value.
        if ($affiliateId = data_get($data, 'affiliation_id')) {
            $panel->affiliate_id = $affiliateId;
        }

        if (isset($data['visibility'])) {
            $panel->is_private = !($data['visibility'] === 'public');;
        }

        $panel->save();

        return $panel;
    }

    /**
     * Fields that must be re-saved on EVERY gpm-general-event, because the
     * payload always carries them and we do not want them to drift.
     *
     * Add to this list rather than scattering the assignments around.
     */
    protected function syncAlwaysFields(Panel $panel, $data)
    {
        // visibility is on the group, not on expert_panel
        if (isset($data['visibility'])) {
            $panel->is_private = !($data['visibility'] === 'public');
        }

        if ($status = data_get($data, 'status')) {
            $panel->wg_status = $status;
        }

        // Inactive state follows the snapshot both ways, so a reactivated group
        // is cleared rather than staying inactive forever. inactive_date only
        // exists on expert panels; working groups go by status alone.
        $expertPanel = data_get($data, 'expert_panel');
        $hasInactiveDate = is_array($expertPanel) && array_key_exists('inactive_date', $expertPanel);

        if ($hasInactiveDate) {
            $inactiveDate = $expertPanel['inactive_date'];
            $panel->inactive_date = $inactiveDate ? Carbon::parse($inactiveDate)->format('Y-m-d H:i:s') : null;
        }

        if ($status || $hasInactiveDate) {
            $panel->is_inactive = static::isInactiveStatus($panel->wg_status) || !empty($panel->inactive_date);
        }

        // SC-VCEPs publish through CIViC rather than ClinVar; GPM sends that link
        // as the group's website_url and it occupies the url_clinvar slot.
        if (data_get($data, 'type') === 'scvcep') {
            if ($websiteUrl = data_get($data, 'website_url')) {
                $panel->url_clinvar = $websiteUrl;
            }
        }

        if ($scope = data_get($data, 'expert_panel.scope_description')) {
            $panel->description = $scope;
        }

        $panel->save();
    }

    /**
     * GPM group statuses that mean the group is no longer active.
     * "applying" is NOT inactive -- the group is still in progress.
     */
    public static function isInactiveStatus($status)
    {
        return in_array(strtolower(trim((string) $status)), ['inactive', 'retired', 'removed'], true);
    }

    public function createMeta($panel, $data)
    {
        //if ($)
    }

    protected function assignParent($panel, $data) {
        if ($gpmId = data_get($data, 'uuid')) {
            $parentPanel = Panel::firstOrNew([
                'gpm_id' => $gpmId
            ]);

            $parentPanel->name = $data['name'];
            $parentPanel->affiliate_type = $data['type'];
            $parentPanel->save();

            $panel->parent_id = $parentPanel->id;
            $panel->save();
        }
    }

    protected function createActivities(Panel $panel, $data)
    {
        if ($type = data_get($data, 'type')) {
            if ($type == 'vcep' || $type == 'scvcep') {
                $this->createVCEPActivities($panel, $data);
            } else if ($type == 'gcep') {
                $this->createGCEPActivities($panel, $data);
            }
        }
    }

    protected function createVCEPActivities(Panel $panel, $data)
    {
        if ($ep_definition_approved = data_get($data, 'expert_panel.vcep_definition_approval')) {
            $activity = $panel->activities()->firstOrNew([
                'activity' => 'ep_definition_approved'
            ]);

            $activity->activity_date = Carbon::parse($ep_definition_approved);
            $activity->save();

        }

        if ($vcep_classification_rules = data_get($data, 'expert_panel.vcep_draft_specification_approval')) {
            $activity = $panel->activities()->firstOrNew([
                'activity' => 'vcep_draft_specifications_approved'
            ]);

            $activity->activity_date = Carbon::parse($vcep_classification_rules);
            $activity->save();
        }

        if ($vcep_pilot_rules = data_get($data, 'expert_panel.vcep_pilot_approval')) {
            $activity = $panel->activities()->firstOrNew([
                'activity' => 'vcep_pilot_approved'
            ]);

            $activity->activity_date = Carbon::parse($vcep_pilot_rules);
            $activity->save();
        }

        if ($vcep_approval = data_get($data, 'expert_panel.vcep_final_approval')) {
            $activity = $panel->activities()->firstOrNew([
                'activity' => 'ep_final_approval'
            ]);

            $activity->activity_date = Carbon::parse($vcep_approval);
            $activity->save();
        }

    }

    protected function createGCEPActivities(Panel $panel, $data)
    {
        if ($gcepDefineGroup = data_get($data, 'status_date')) {
            $activity = $panel->activities()->firstOrNew([
                'activity' => 'ep_definition_approved'
            ]);

            $activity->activity_date = Carbon::parse($gcepDefineGroup);
            $activity->save();

        }

        if ($gcepApproval = data_get($data, 'expert_panel.gcep_final_approval')) {
            $activity = $panel->activities()->firstOrNew([
                'activity' => 'ep_final_approval'
            ]);

            $activity->activity_date = Carbon::parse($gcepApproval);
            $activity->save();
        }
    }

    /**
     * GPM roles that must never appear in a panel's membership on the website.
     * Compared case-insensitively after trimming.
     */
    protected $excludedGroupRoles = [
        'NIH Extramural Rep',
    ];

    public function assignMembers(Panel $panel, $members = null)
    {
        // A null members list means the event carried no membership at all, so
        // the existing attachments are left alone. An ARRAY -- including an empty
        // one -- is the authoritative roster for this group.
        if (!is_array($members)) {
            return;
        }

        // Collected rather than attached one at a time, so the sync() at the end
        // can DETACH anyone no longer on the roster. syncWithoutDetaching() only
        // ever added, which is why members removed in GPM stayed on the website:
        // they remained in the pivot, so getMembersByType() kept returning them
        // and they were still sent to ProcessWire.
        $roster = array();

        foreach ($members as $member) {

            // Excluded roles simply never enter the roster, so sync() removes
            // them if they were attached by an earlier run.
            if ($this->hasExcludedRole($member)) {
                continue;
            }

            $memberObj = Member::firstOrNew([
                'gpm_id' => data_get($member, 'uuid')
            ]);

            if ($name = data_get($member, 'name')) {
                $names = explode(' ', $name, 2);
                $memberObj->first_name = $names[0];
                if (isset($names[1])) {
                    $memberObj->last_name = $names[1];
                }
            }

            if ($firstName = data_get($member, 'first_name')) {
                $memberObj->first_name = $firstName;
            }

             if ($email = data_get($member, 'email')) {
                $memberObj->email = $email;
            }

            if ($lastName = data_get($member, 'last_name')) {
                $memberObj->last_name = $lastName;
            }

            if ($credentials = data_get($member, 'credentials')) {
                $memberObj->credentials = is_array($credentials) ? implode(', ', $credentials) : $credentials;
            }

            if ($institution = data_get($member, 'institution')) {
                $memberObj->institution = is_array($credentials) ? json_encode($institution) : json_encode([$credentials]);
            }

            //$memberObj->email = $member['email'];

            $memberObj->profile_photo = data_get($member, 'profile_photo');
            $memberObj->save();

            $roles = data_get($member, 'roles', array());

            $roster[$memberObj->id] = [
                'role' => $memberObj->panelPosition($roles),
                'group_roles' => json_encode($roles)
            ];
        }

        // sync() attaches/updates everyone on the roster and detaches everyone
        // else -- the removal half that was missing.
        $panel->members()->sync($roster);
    }

    /**
     * Does this GPM member carry a role we exclude from the website?
     */
    public function hasExcludedRole($member)
    {
        $roles = data_get($member, 'roles');

        if (!is_array($roles) || !count($roles)) {
            return false;
        }

        foreach ($roles as $role) {
            foreach ($this->excludedGroupRoles as $excluded) {
                if (strcasecmp(trim((string) $role), $excluded) === 0) {
                    return true;
                }
            }
        }

        return false;
    }
}
