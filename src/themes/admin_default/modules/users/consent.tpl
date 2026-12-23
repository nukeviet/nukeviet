<div class="alert alert-info">{$LANG->getModule('consent_note')}</div>

<div class="card mb-4">
    <div class="card-header">
        <h5 class="mb-0">{$LANG->getModule('consent_documents')}</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive-lg table-card pb-1">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-nowrap">{$LANG->getModule('consent_title')}</th>
                        <th class="text-nowrap">{$LANG->getModule('consent_version')}</th>
                        <th class="text-nowrap text-center" style="width: 10%;">{$LANG->getGlobal('actions')}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach from=$DOCUMENTS item=row}
                    <tr>
                        <td>
                            {if not empty($row.link)}
                            <a href="{$row.link}" target="_blank" class="fw-medium" title="{$LANG->getModule('consent_view_public')}">{$row.title}<i class="fa-solid fa-arrow-up-right-from-square fa-xs ms-1"></i></a>
                            {else}
                            <span class="fw-medium">{$row.title}</span>
                            {/if}
                            <div class="small text-muted">{$row.code}</div>
                        </td>
                        <td>{include file='consent_version.tpl'}</td>
                        <td class="text-center text-nowrap">
                            <a href="{$BASE_URL}&amp;id={$row.id}" class="btn btn-sm btn-secondary" title="{$LANG->getGlobal('edit')}" aria-label="{$LANG->getGlobal('edit')}"><i class="fa-solid fa-pen"></i></a>
                            {if not empty($row.version_id)}
                            <button type="button" class="btn btn-sm btn-info" data-toggle="consentHistory" data-id="{$row.id}" data-checkss="{$CHECKSS}" title="{$LANG->getModule('consent_history')}" aria-label="{$LANG->getModule('consent_history')}"><i class="fa-solid fa-clock-rotate-left" data-icon="fa-clock-rotate-left"></i></button>
                            {/if}
                        </td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h5 class="mb-0">{$LANG->getModule('consent_purposes')}</h5>
        <a href="{$BASE_URL}&amp;add=1" class="btn btn-sm btn-primary"><i class="fa-solid fa-plus me-1"></i>{$LANG->getModule('consent_add')}</a>
    </div>
    <div class="card-body">
        {if not empty($PURPOSES)}
        <div class="table-responsive-lg table-card pb-1">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th class="text-nowrap" style="width: 10%;">{$LANG->getModule('weight')}</th>
                        <th class="text-nowrap">{$LANG->getModule('consent_title')}</th>
                        <th class="text-nowrap">{$LANG->getModule('consent_required')}</th>
                        <th class="text-nowrap">{$LANG->getModule('consent_version')}</th>
                        <th class="text-nowrap text-center" style="width: 12%;">{$LANG->getGlobal('actions')}</th>
                    </tr>
                </thead>
                <tbody>
                    {foreach from=$PURPOSES item=row name=purposes}
                    <tr>
                        <td>
                            <select name="weight_{$row.id}" class="form-select form-select-sm fw-75" data-toggle="consentWeight" data-id="{$row.id}" data-checkss="{$CHECKSS}" aria-label="{$LANG->getModule('weight')}">
                                {for $weight=1 to $smarty.foreach.purposes.total}
                                <option value="{$weight}"{if $weight eq $smarty.foreach.purposes.iteration} selected{/if}>{$weight}</option>
                                {/for}
                            </select>
                        </td>
                        <td>
                            {if not empty($row.link)}
                            <a href="{$row.link}" target="_blank" class="fw-medium" title="{$LANG->getModule('consent_view_public')}">{$row.title}<i class="fa-solid fa-arrow-up-right-from-square fa-xs ms-1"></i></a>
                            {else}
                            <span class="fw-medium">{$row.title}</span>
                            {/if}
                            <div class="small text-muted">{$row.code}{if not $row.status} · <span class="text-warning-emphasis">{$LANG->getModule('consent_hidden')}</span>{/if}</div>
                        </td>
                        <td>{if $row.is_required}{$LANG->getModule('consent_required')}{else}{$LANG->getModule('consent_optional')}{/if}</td>
                        <td>{include file='consent_version.tpl'}</td>
                        <td class="text-center text-nowrap">
                            <a href="{$BASE_URL}&amp;id={$row.id}" class="btn btn-sm btn-secondary" title="{$LANG->getGlobal('edit')}" aria-label="{$LANG->getGlobal('edit')}"><i class="fa-solid fa-pen"></i></a>
                            {if not empty($row.version_id)}
                            <button type="button" class="btn btn-sm btn-info" data-toggle="consentHistory" data-id="{$row.id}" data-checkss="{$CHECKSS}" title="{$LANG->getModule('consent_history')}" aria-label="{$LANG->getModule('consent_history')}"><i class="fa-solid fa-clock-rotate-left" data-icon="fa-clock-rotate-left"></i></button>
                            {/if}
                            <button type="button" class="btn btn-sm btn-danger" data-toggle="consentDelete" data-id="{$row.id}" data-checkss="{$CHECKSS}" title="{$LANG->getGlobal('delete')}" aria-label="{$LANG->getGlobal('delete')}"><i class="fa-solid fa-trash" data-icon="fa-trash"></i></button>
                        </td>
                    </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        {else}
        <div class="alert alert-info mb-0">{$LANG->getGlobal('no_data')}</div>
        {/if}
    </div>
</div>

<div id="consent-history-modal" class="modal fade" tabindex="-1" aria-labelledby="consentHistoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="consentHistoryModalLabel"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{$LANG->getGlobal('close')}"></button>
            </div>
            <div class="modal-body"></div>
        </div>
    </div>
</div>
