<?php

namespace anvildev\simpleform\elements\db;

use anvildev\simpleform\elements\Form;
use Craft;
use craft\elements\db\ElementQuery;
use craft\helpers\Db;

/**
 * @extends ElementQuery<Form>
 *
 * @method Form[] all($db = null)
 * @method Form|null one($db = null)
 * @method Form|null nth(int $n, $db = null)
 */
class FormQuery extends ElementQuery
{
    /**
     * Declaring this real class-level property (not assigning it at
     * runtime) is what makes Craft 6 auto-join this table — it replaces
     * joinElementTable(), which beforePrepare() below still calls for
     * Craft 5. Craft 5's own ElementQuery has no such property, so this
     * is just an unused extra property there.
     */
    protected string $table = 'simpleform_forms';

    public ?string $handle = null;
    public ?string $name = null;

    public function handle(?string $value = null): static
    {
        $this->handle = $value;
        return $this;
    }

    public function name(?string $value = null): static
    {
        $this->name = $value;
        return $this;
    }

    protected function beforePrepare(): bool
    {
        // Shared columns: joined on the element id.
        $this->joinElementTable('simpleform_forms');

        // Per-site content: joined on (formId = element id) AND the resolved site.
        // joinElementTable only joins on id, so the per-site join is added manually.
        $joinSiteId = $this->resolveJoinSiteId();
        $this->query->leftJoin(
            ['simpleform_forms_sites' => '{{%simpleform_forms_sites}}'],
            '[[simpleform_forms_sites.formId]] = [[simpleform_forms.id]] AND [[simpleform_forms_sites.siteId]] = :ffsSite',
            [':ffsSite' => $joinSiteId]
        );
        $this->subQuery->leftJoin(
            ['simpleform_forms_sites' => '{{%simpleform_forms_sites}}'],
            '[[simpleform_forms_sites.formId]] = [[elements.id]] AND [[simpleform_forms_sites.siteId]] = :ffsSiteSub',
            [':ffsSiteSub' => $joinSiteId]
        );

        $this->query->select([
            'simpleform_forms.name',
            'simpleform_forms.handle',
            'simpleform_forms.propagationMethod',
            'simpleform_forms.allowSaveResume',
            'simpleform_forms.postSubmitAction',
            'simpleform_forms.redirectEntryId',
            'simpleform_forms.openDate',
            'simpleform_forms.closeDate',
            'simpleform_forms.submissionLimit',
            'simpleform_forms.requireLogin',
            'simpleform_forms.submissionsPerUser',
            'simpleform_forms.guestLimitKey',
            'simpleform_forms.templatePath',
            'simpleform_forms.useCustomTemplate',
            'simpleform_forms.preventDuplicates',
            'simpleform_forms.duplicateWindowMinutes',
            'simpleform_forms.duplicateKey',
            'simpleform_forms.allowEditing',
            'simpleform_forms.editWindowMinutes',
            'simpleform_forms.quizMode',
            'simpleform_forms.quizGradeBands',
            'simpleform_forms.autoCaptureAttribution',
            'simpleform_forms.capturePartials',
            'simpleform_forms.renderMode',
            'simpleform_forms.prefillFromQuery',
            'simpleform_forms_sites.description',
            'simpleform_forms_sites.emailTo',
            'simpleform_forms_sites.emailSubject',
            'simpleform_forms_sites.emailReplyTo',
            'simpleform_forms_sites.emailBody',
            'simpleform_forms_sites.submitMessage',
            'simpleform_forms_sites.errorMessage',
            'simpleform_forms_sites.redirectUrl',
            'simpleform_forms_sites.closedMessage',
            'simpleform_forms_sites.loginRequiredMessage',
            'simpleform_forms_sites.userLimitMessage',
            // title is supplied from elements_sites.title via the element column map
        ]);

        if ($this->handle !== null) {
            $this->subQuery->andWhere(
                Db::parseParam('simpleform_forms.handle', $this->handle)
            );
        }

        if ($this->name !== null) {
            $this->subQuery->andWhere(
                Db::parseParam('simpleform_forms.name', $this->name)
            );
        }

        return parent::beforePrepare();
    }

    /**
     * Craft 6 never calls beforePrepare() at all — this is the real hook
     * there. Translates the same joins/select/filters above to the new
     * Illuminate\Database\Query\Builder ($this->query is no longer split
     * into query/subQuery, and has no andWhere()/joinElementTable()).
     */
    protected function elementQueryBeforeQuery(): void
    {
        parent::elementQueryBeforeQuery();

        $joinSiteId = $this->resolveJoinSiteId();
        $this->query->leftJoin('simpleform_forms_sites', function($join) use ($joinSiteId) {
            $join->on('simpleform_forms_sites.formId', '=', 'simpleform_forms.id')
                ->where('simpleform_forms_sites.siteId', '=', $joinSiteId);
        });

        $this->query->addSelect([
            'simpleform_forms.name',
            'simpleform_forms.handle',
            'simpleform_forms.propagationMethod',
            'simpleform_forms.allowSaveResume',
            'simpleform_forms.postSubmitAction',
            'simpleform_forms.redirectEntryId',
            'simpleform_forms.openDate',
            'simpleform_forms.closeDate',
            'simpleform_forms.submissionLimit',
            'simpleform_forms.requireLogin',
            'simpleform_forms.submissionsPerUser',
            'simpleform_forms.guestLimitKey',
            'simpleform_forms.templatePath',
            'simpleform_forms.useCustomTemplate',
            'simpleform_forms.preventDuplicates',
            'simpleform_forms.duplicateWindowMinutes',
            'simpleform_forms.duplicateKey',
            'simpleform_forms.allowEditing',
            'simpleform_forms.editWindowMinutes',
            'simpleform_forms.quizMode',
            'simpleform_forms.quizGradeBands',
            'simpleform_forms.autoCaptureAttribution',
            'simpleform_forms.capturePartials',
            'simpleform_forms.renderMode',
            'simpleform_forms.prefillFromQuery',
            'simpleform_forms_sites.description',
            'simpleform_forms_sites.emailTo',
            'simpleform_forms_sites.emailSubject',
            'simpleform_forms_sites.emailReplyTo',
            'simpleform_forms_sites.emailBody',
            'simpleform_forms_sites.submitMessage',
            'simpleform_forms_sites.errorMessage',
            'simpleform_forms_sites.redirectUrl',
            'simpleform_forms_sites.closedMessage',
            'simpleform_forms_sites.loginRequiredMessage',
            'simpleform_forms_sites.userLimitMessage',
        ]);

        if ($this->handle !== null) {
            $this->query->whereParam('simpleform_forms.handle', $this->handle);
        }

        if ($this->name !== null) {
            $this->query->whereParam('simpleform_forms.name', $this->name);
        }
    }

    /**
     * Resolve a concrete siteId for the per-site content join. When the query targets
     * multiple sites ('*' / array), fall back to the current site for the content columns.
     */
    private function resolveJoinSiteId(): int
    {
        $siteId = $this->siteId;

        if (is_int($siteId)) {
            return $siteId;
        }

        // A single-target query may arrive as a non-zero-indexed array (e.g. during a
        // propagating save Craft passes the resolved site ids), so don't assume key 0.
        if (is_array($siteId) && count($siteId) === 1) {
            $only = array_values($siteId)[0];
            if (is_numeric($only)) {
                return (int)$only;
            }
        }

        return Craft::$app->getSites()->getCurrentSite()->id;
    }
}
