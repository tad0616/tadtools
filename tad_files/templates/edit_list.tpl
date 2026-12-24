<div class="tad-files tad-files--edit"<{if $editable}> data-tad-files="<{$config|escape:'html'}>"<{/if}>>
    <{if $hint}><p class="tad-files__hint" data-tf-hint><{$smarty.const._TADFILES_SORT_HINT|escape:'html'}></p><{/if}>
    <ol class="tad-files__list tad-files__list--<{$mode}>" data-tf-list>
        <{foreach $files as $file}>
            <li class="tad-files__item" data-tf-item="<{$file.id}>" data-tf-name="<{$file.name|escape:'html'}>">
                <{if $thumbs}>
                    <div class="tad-files__media">
                        <{if $file.view}>
                            <a href="<{$file.view|escape:'html'}>" class="tad-files-preview" data-type="<{$file.view_type}>" data-gallery="<{$gallery|escape:'html'}>" title="<{$file.name|escape:'html'}>" aria-label="<{$file.label.view|escape:'html'}>"><img src="<{$file.thumb|escape:'html'}>" alt="<{$file.name|escape:'html'}>" loading="lazy" data-tf-image></a>
                        <{else}>
                            <button type="button" class="tad-files__icon-link" data-tf-download="<{$file.download|escape:'html'}>" title="<{$file.label.download|escape:'html'}>" aria-label="<{$file.label.download|escape:'html'}>"><img src="<{$file.thumb|escape:'html'}>" alt=""></button>
                        <{/if}>
                    </div>
                <{/if}>
                <{if $names || $mode == 'full' || $mode == 'list'}>
                    <div class="tad-files__body">
                        <{if $mode == 'list' && $file.view}>
                            <a href="<{$file.view|escape:'html'}>" class="tad-files-link tad-files-preview" data-type="<{$file.view_type}>" data-gallery="<{$gallery|escape:'html'}>" title="<{$file.label.view|escape:'html'}>"><{$file.name|escape:'html'}></a>
                        <{elseif $mode == 'list'}>
                            <button type="button" class="tad-files-link" data-tf-download="<{$file.download|escape:'html'}>" title="<{$file.label.download|escape:'html'}>"><{$file.name|escape:'html'}></button>
                        <{elseif $names}>
                            <div class="tad-files__name"><{$file.name|escape:'html'}></div>
                        <{/if}>
                        <{if $mode == 'full'}>
                            <div class="tad-files__note"><{$file.note|escape:'html'}></div>
                            <label class="tad-files__sr" for="tf_desc_<{$file.id}>"><{$file.label.desc|escape:'html'}></label>
                            <textarea name="<{$field|escape:'html'}>_save_description[<{$file.id}>]" id="tf_desc_<{$file.id}>" rows="2" class="form-control"><{$file.description|escape:'html'}></textarea>
                            <{if $file.groups}>
                                <fieldset class="tad-files__groups">
                                    <legend><{$smarty.const._TUF_PERMISSION_NOTE|escape:'html'}></legend>
                                    <{foreach $file.groups as $group}>
                                        <label><input type="checkbox" name="dl_group[<{$file.id}>][]" value="<{$group.id}>"<{if $group.checked}> checked<{/if}>> <{$group.name|escape:'html'}></label>
                                    <{/foreach}>
                                </fieldset>
                            <{/if}>
                        <{/if}>
                    </div>
                <{/if}>
                <{include file=$tools_tpl}>
            </li>
        <{/foreach}>
    </ol>
    <p class="tad-files__status" role="status" data-tf-status></p>
</div>
