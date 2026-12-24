<div class="tad-files__tools">
    <{if $sortable}>
        <span class="tad-files__handle" data-tf-drag aria-hidden="true" title="<{$smarty.const._TADFILES_DRAG|escape:'html'}>"><span class="tad-files__icon tad-files__icon--grip"></span></span>
        <button type="button" class="tad-files__btn" data-tf-move="-1" aria-label="<{$file.label.up|escape:'html'}>" title="<{$file.label.up|escape:'html'}>"<{if $file.first}> disabled<{/if}>><span class="tad-files__icon tad-files__icon--up" aria-hidden="true"></span></button>
        <button type="button" class="tad-files__btn" data-tf-move="1" aria-label="<{$file.label.down|escape:'html'}>" title="<{$file.label.down|escape:'html'}>"<{if $file.last}> disabled<{/if}>><span class="tad-files__icon tad-files__icon--down" aria-hidden="true"></span></button>
    <{/if}>
    <{if $file.rotatable && $thumbs}>
        <button type="button" class="tad-files__btn" data-tf-rotate="left" aria-label="<{$file.label.left|escape:'html'}>" title="<{$file.label.left|escape:'html'}>"><span class="tad-files__icon tad-files__icon--left" aria-hidden="true"></span></button>
        <button type="button" class="tad-files__btn" data-tf-rotate="right" aria-label="<{$file.label.right|escape:'html'}>" title="<{$file.label.right|escape:'html'}>"><span class="tad-files__icon tad-files__icon--right" aria-hidden="true"></span></button>
    <{/if}>
    <{if $editable}>
        <button type="button" class="tad-files__btn tad-files__btn--danger" data-tf-delete aria-label="<{$file.label.delete|escape:'html'}>" title="<{$file.label.delete|escape:'html'}>"><span class="tad-files__icon tad-files__icon--trash" aria-hidden="true"></span></button>
    <{/if}>
</div>
