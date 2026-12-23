{if not $POPUP}
<h1 class="mb-1">{$ITEM.title}</h1>
{/if}
<p class="text-muted small mb-4">{$LANG->getModule('consent_updated', $UPDATED|ddate)}</p>
<div class="article-body mb-4">{$ITEM.content}</div>
{if not empty($PURPOSES)}
<hr class="my-4">
<h2 class="mb-3">{$LANG->getModule('consent_appendix')}</h2>
{foreach from=$PURPOSES key=code item=purpose}
<section class="mb-4" id="purpose-{$code}">
    <h3 class="mb-2">
        {$purpose.title}
        {if $purpose.is_required}
        <span class="text-danger">({$LANG->getModule('consent_required')})</span>
        {else}
        <span class="text-success">({$LANG->getModule('consent_optional')})</span>
        {/if}
    </h3>
    <div class="article-body">{$purpose.content}</div>
</section>
{/foreach}
{/if}
{if not empty($OTHER)}
<hr class="my-4">
<a href="{$OTHER.link}"><i class="fa-solid fa-file-lines me-1"></i>{$OTHER.title}</a>
{/if}
