{if empty($row.version_id)}
<span class="badge text-bg-warning">{$LANG->getModule('consent_unpublished')}</span>
{else}
<span>{$LANG->getModule('consent_version_info', $row.version, $row.publish_time|ddatetime)}</span>
{if $row.changed}
<div><span class="badge text-bg-warning">{$LANG->getModule('consent_changed')}</span></div>
{/if}
{/if}
