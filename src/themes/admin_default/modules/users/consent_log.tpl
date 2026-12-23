{if empty($LOGS)}
<div class="p-3">
    <div class="alert alert-info mb-0">{$LANG->getModule('consent_log_empty')}</div>
</div>
{else}
<div class="table-responsive">
    <table class="table table-striped align-middle mb-0">
        <thead>
            <tr>
                <th>{$LANG->getModule('consent_title')}</th>
                <th class="text-nowrap">{$LANG->getModule('consent_version')}</th>
                <th class="text-nowrap">{$LANG->getGlobal('status')}</th>
                <th class="text-nowrap">{$LANG->getModule('consent_source')}</th>
                <th class="text-nowrap">{$LANG->getGlobal('ip')}</th>
                <th class="text-nowrap">{$LANG->getGlobal('time')}</th>
            </tr>
        </thead>
        <tbody>
            {foreach from=$LOGS item=log}
            <tr>
                <td>{$log.title}</td>
                <td class="text-nowrap">
                    {$log.version}
                    {if not empty($log.version_id) and $log.version_id eq $log.current_id}
                    <span class="badge text-bg-success ms-1">{$LANG->getModule('consent_current')}</span>
                    {/if}
                </td>
                <td class="text-nowrap">{if $log.action}<span class="text-success">{$LANG->getModule('consent_action1')}</span>{else}<span class="text-danger">{$LANG->getModule('consent_action0')}</span>{/if}</td>
                <td class="text-nowrap">{if $log.source eq 'register'}{$LANG->getModule('consent_source_register')}{else}{$log.source|escape:'html'}{/if}</td>
                <td class="text-nowrap">{$log.ip|escape:'html'}</td>
                <td class="text-nowrap">{$log.add_time|ddatetime}</td>
            </tr>
            {/foreach}
        </tbody>
    </table>
</div>
{/if}
