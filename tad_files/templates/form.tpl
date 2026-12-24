<div class="tad-files tad-files--form" data-tf-form="<{$rules|escape:'html'}>">
    <input type="file" name="<{$field|escape:'html'}>[]" id="<{$id|escape:'html'}>" title="<{$smarty.const._TUF_SELECT_FILE|escape:'html'}>" class="form-control<{if $required}> validate[required]<{/if}>"<{if $multiple}> multiple<{/if}><{if $accept}> accept="<{$accept|escape:'html'}>"<{/if}><{if $required}> aria-required="true"<{/if}> aria-describedby="<{$id|escape:'html'}>-error">
    <p class="tad-files__error" id="<{$id|escape:'html'}>-error" role="alert" data-tf-error hidden></p>
    <{if $groups}>
        <fieldset class="tad-files__groups">
            <legend><{$smarty.const._TUF_PERMISSION_NOTE|escape:'html'}></legend>
            <{foreach $groups as $group}>
                <label><input type="checkbox" name="dl_group[new][]" value="<{$group.id}>"> <{$group.name|escape:'html'}></label>
            <{/foreach}>
        </fieldset>
    <{/if}>
    <{$list}>
</div>
