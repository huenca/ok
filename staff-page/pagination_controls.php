<?php
// This component expects the following variables to be defined in the parent script:
// - $current_page: The current active page number.
// - $total_pages: The total number of pages.
// - $base_url: The base URL for pagination links, including any search/filter queries.
// - $total_entries: The total number of records.
// - $entries_per_page: The number of entries per page.

$offset = ($current_page - 1) * $entries_per_page;
?>
<div class="pagination-footer">
    <div class="entry-info">
        Showing <?php echo min($offset + 1, $total_entries); ?> to <?php echo min($offset + $entries_per_page, $total_entries); ?> of <?php echo $total_entries; ?> entries
    </div>
    <div class="pagination-controls">
        <a href="<?php echo $base_url; ?>&page=<?php echo max(1, $current_page - 1); ?>" class="btn btn-pagination <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">Previous</a>
        
        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
            <a href="<?php echo $base_url; ?>&page=<?php echo $i; ?>" class="btn btn-pagination <?php echo ($i == $current_page) ? 'active' : ''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
        
        <a href="<?php echo $base_url; ?>&page=<?php echo min($total_pages, $current_page + 1); ?>" class="btn btn-pagination <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">Next</a>
    </div>
</div>

