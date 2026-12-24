<form method="post" class="ajax-submit" action="{$FORM_ACTION}" novalidate>
    <input type="hidden" name="save" value="1">
    <input type="hidden" name="checkss" value="{$CHECKSS}">
    <div class="card">
        <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
            <h5 class="mb-0">{if empty($ROW.id)}{$LANG->getModule('consent_add')}{else}{$ROW.title}{/if}</h5>
            <a href="{$BASE_URL}" class="btn btn-sm btn-secondary"><i class="fa-solid fa-arrow-left me-1"></i>{$LANG->getModule('consent')}</a>
        </div>
        <div class="card-body">
            {if not empty($ROW.id)}
            <div class="alert {if empty($PUBLISHED)}alert-warning{else}alert-info{/if}">
                {if empty($PUBLISHED)}
                {$LANG->getModule('consent_unpublished')}.
                {else}
                {$LANG->getModule('consent_version_info', $PUBLISHED.version_name, $PUBLISHED.publish_time|ddatetime)}.
                <a href="{$PUBLIC_LINK}" target="_blank">{$LANG->getModule('consent_view_public')}</a>
                {/if}
            </div>
            {/if}
            <div class="row g-3">
                {if not $IS_DOCUMENT}
                <div class="col-md-4">
                    <label for="consent_code" class="form-label fw-medium">{$LANG->getModule('consent_code')} <span class="text-danger">(*)</span></label>
                    <input type="text" class="form-control" id="consent_code" name="code" value="{$ROW.code}" maxlength="50"{if not empty($ROW.id)} disabled{/if}>
                    <div class="invalid-feedback"></div>
                    <div class="form-text">{$LANG->getModule('consent_code_note')}</div>
                </div>
                <div class="col-md-8">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="consent_is_required" name="is_required" value="1"{if $ROW.is_required} checked{/if}>
                        <label class="form-check-label" for="consent_is_required">{$LANG->getModule('consent_required')}</label>
                    </div>
                    <div class="form-text">{$LANG->getModule('consent_required_note')}</div>
                    <div class="form-check form-switch mt-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="consent_status" name="status" value="1"{if $ROW.status} checked{/if}>
                        <label class="form-check-label" for="consent_status">{$LANG->getModule('consent_status')}</label>
                    </div>
                </div>
                {/if}
                <div class="col-12">
                    <div class="form-text mb-2">{$LANG->getModule('consent_langs_note')}</div>
                    <ul class="nav nav-tabs" role="tablist">
                        {foreach from=$FORM_LANGS item=flang}
                        <li class="nav-item" role="presentation">
                            <button class="nav-link{if $flang.key eq $smarty.const.NV_LANG_DATA} active{/if}" id="consent-tab-{$flang.key}" data-bs-toggle="tab" data-bs-target="#consent-pane-{$flang.key}" type="button" role="tab" aria-controls="consent-pane-{$flang.key}" aria-selected="{if $flang.key eq $smarty.const.NV_LANG_DATA}true{else}false{/if}">{$flang.name}</button>
                        </li>
                        {/foreach}
                    </ul>
                    <div class="tab-content border border-top-0 rounded-bottom p-3">
                        {foreach from=$FORM_LANGS item=flang}
                        <div class="tab-pane fade{if $flang.key eq $smarty.const.NV_LANG_DATA} show active{/if}" id="consent-pane-{$flang.key}" role="tabpanel" aria-labelledby="consent-tab-{$flang.key}" tabindex="0">
                            <div class="mb-3">
                                <label for="consent_title_{$flang.key}" class="form-label fw-medium">{$LANG->getModule('consent_title')} <span class="text-danger">(*)</span></label>
                                <input type="text" class="form-control" id="consent_title_{$flang.key}" name="title_{$flang.key}" value="{$flang.title}" maxlength="250">
                                <div class="invalid-feedback"></div>
                            </div>
                            <div>
                                <div class="form-label fw-medium">{$LANG->getModule('content')} <span class="text-danger">(*)</span></div>
                                {$flang.editor}
                                <div class="invalid-feedback"></div>
                            </div>
                        </div>
                        {/foreach}
                    </div>
                </div>
                <div class="col-md-4">
                    <label for="consent_version_name" class="form-label fw-medium">{$LANG->getModule('consent_version_name')}</label>
                    <input type="text" class="form-control" id="consent_version_name" name="version_name" value="{$PUBLISHED.version_name|default:''}" maxlength="30">
                    <div class="invalid-feedback"></div>
                    <div class="form-text">{$LANG->getModule('consent_version_name_note')}</div>
                </div>
            </div>
        </div>
        <div class="card-footer text-center">
            <button type="submit" class="btn btn-secondary" name="publish" value="0">
                <i class="fa-solid fa-floppy-disk me-2"></i>{$LANG->getModule('consent_save')}
            </button>
            <button type="submit" class="btn btn-primary" name="publish" value="1">
                <i class="fa-solid fa-check me-2"></i>{$LANG->getModule('consent_save_publish')}
            </button>
        </div>
    </div>
</form>
