<{if $mode == 'url'}>
<ul class="tad-files tad-files__urls <{$class|escape:'html'}>"<{if $described_by}> aria-describedby="<{$described_by|escape:'html'}>"<{/if}>>
    <{foreach $files as $file}>
        <li><{$file.name_html}> : <a href="<{$file.link|escape:'html'}>"><{$file.link|escape:'html'}></a></li>
    <{/foreach}>
</ul>
<{elseif $mode == 'filename'}>
<ol class="tad-files tad-files__names <{$class|escape:'html'}>" style="<{$style|escape:'html'}>"<{if $described_by}> aria-describedby="<{$described_by|escape:'html'}>"<{/if}>>
    <{foreach $files as $file}>
        <li>
            <{if $file.view}>
                <a href="<{$file.view|escape:'html'}>" class="tad-files-link <{if $file.lightbox}><{$link_class}><{/if}>" target="<{$target|escape:'html'}>" title="<{$file.title|escape:'html'}>"<{if $file.lightbox}> data-type="<{$file.type}>" data-gallery="<{$gallery|escape:'html'}>"<{/if}>><{$file.name_html}></a>
            <{else}>
                <button type="button" class="tad-files-link" data-tf-download="<{$file.download|escape:'html'}>" title="<{$file.label|escape:'html'}>"><{$file.name_html}></button>
            <{/if}>
            <{if $show_counter}><span class="tad-files__counter"><{$file.counter|escape:'html'}></span><{/if}>
        </li>
    <{/foreach}>
</ol>
<{elseif $mode == 'small'}>
<span class="tad-files tad-files__icons <{$class|escape:'html'}>">
    <{foreach $files as $file}>
        <{if $file.view}>
            <a href="<{$file.view|escape:'html'}>" class="tad-files__mini <{if $file.lightbox}><{$link_class}><{/if}>" target="<{$target|escape:'html'}>" title="<{$file.title|escape:'html'}>"<{if $file.lightbox}> data-type="<{$file.type}>" data-gallery="<{$gallery|escape:'html'}>"<{/if}>><img src="<{$file.icon|escape:'html'}>" alt="<{$file.label|escape:'html'}>"></a>
        <{else}>
            <button type="button" class="tad-files__mini" data-tf-download="<{$file.download|escape:'html'}>" title="<{$file.title|escape:'html'}>"><img src="<{$file.icon|escape:'html'}>" alt="<{$file.label|escape:'html'}>"></button>
        <{/if}>
    <{/foreach}>
</span>
<{else}>
<ul class="tad-files tad-files__grid <{$class|escape:'html'}>" style="<{$style|escape:'html'}>"<{if $described_by}> aria-describedby="<{$described_by|escape:'html'}>"<{/if}>>
    <{foreach $files as $file}>
        <li class="tad-files__card"<{if $item_style}> style="<{$item_style|escape:'html'}>"<{/if}>>
            <{if $file.view}>
                <a href="<{$file.view|escape:'html'}>" class="tad-files__thumb<{if $file.is_image}> tad-files__thumb--image<{/if}> <{if $file.lightbox}><{$link_class}><{/if}>" target="<{$target|escape:'html'}>" title="<{$file.title|escape:'html'}>" aria-label="<{$file.label|escape:'html'}>"<{if $file.lightbox}> data-type="<{$file.type}>" data-gallery="<{$gallery|escape:'html'}>"<{/if}><{if $thumb_style}> style="<{$thumb_style|escape:'html'}>"<{/if}>><img src="<{$file.image|escape:'html'}>" alt="<{$file.alt|escape:'html'}>" loading="lazy"></a>
            <{else}>
                <button type="button" class="tad-files__thumb" data-tf-download="<{$file.download|escape:'html'}>" title="<{$file.name|escape:'html'}>" aria-label="<{$file.label|escape:'html'}>"<{if $thumb_style}> style="<{$thumb_style|escape:'html'}>"<{/if}>><img src="<{$file.image|escape:'html'}>" alt="<{$file.alt|escape:'html'}>" loading="lazy"></button>
            <{/if}>
            <{if $file.text}><div class="tad-files__caption"><{$file.text|escape:'html'}></div><{/if}>
            <{if $show_counter}><div class="tad-files__counter"><{$file.counter|escape:'html'}></div><{/if}>
        </li>
    <{/foreach}>
</ul>
<{/if}>
