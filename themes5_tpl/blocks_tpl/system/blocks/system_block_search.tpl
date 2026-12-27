<div class="text-center">
    <form role="search" action="<{$xoops_url}>/search.php" method="get">
        <div class="input-group">
            <input class="form-control" type="text" name="query" title="search" placeholder="<{$smarty.const._THEME_SEARCH_TEXT}>">
            <input type="hidden" name="action" value="results">
            <button class="btn btn-info" type="submit"><i class="fa fa-magnifying-glass" aria-hidden="true"></i><span class="visually-hidden"><{$smarty.const._TF_SEARCH}></span></button>
        </div>
    </form>

    <p class="text-end">
        <a href="<{$xoops_url}>/search.php">
            <{$block.lang_advsearch}>
        </a>
    </p>
</div>