{if empty($VERSIONS)}
<div class="alert alert-info mb-0">{$LANG->getModule('consent_unpublished')}</div>
{else}
<div class="accordion" id="consent-history-list">
    {foreach from=$VERSIONS item=version}
    <div class="accordion-item">
        <h2 class="accordion-header">
            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#consent-history-{$version.id}" aria-expanded="false" aria-controls="consent-history-{$version.id}">
                <span class="d-flex flex-wrap align-items-center gap-2 w-100 me-2">
                    <span class="fw-medium">{$LANG->getModule('consent_version')} {$version.version_name}</span>
                    {if $version.id eq $ROW.version_id}
                    <span class="badge text-bg-success">{$LANG->getModule('consent_current')}</span>
                    {/if}
                    <span class="small text-muted ms-auto">{$version.publish_time|ddatetime}{if not empty($version.username)} · {$version.username|escape:'html'}{/if} · {$LANG->getModule('consent_agree_total', $version.agree_total|dnumber)}</span>
                </span>
            </button>
        </h2>
        <div id="consent-history-{$version.id}" class="accordion-collapse collapse" data-bs-parent="#consent-history-list">
            <div class="accordion-body">
                <h5 class="mb-1">{$version.title}</h5>
                {if not $IS_DOCUMENT}
                <div class="small mb-3">{if $version.is_required}<span class="text-danger">({$LANG->getModule('consent_required')})</span>{else}<span class="text-success">({$LANG->getModule('consent_optional')})</span>{/if}</div>
                {/if}
                <div class="mt-3">{$version.content}</div>
            </div>
        </div>
    </div>
    {/foreach}
</div>
{/if}
