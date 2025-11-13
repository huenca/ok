<?php
// This component expects the following variables to be defined in the parent script:
// - $current_page: The current active page number.
// - $total_pages: The total number of pages.
// - $entries_per_page: The number of entries displayed per page.
?>
<div class="pagination-controls">
    <a href="?entries=<?php echo $entries_per_page; ?>&page=<?php echo max(1, $current_page - 1); ?>" class="btn btn-pagination <?php echo ($current_page <= 1) ? 'disabled' : ''; ?>">Previous</a>
    
    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
        <a href="?entries=<?php echo $entries_per_page; ?>&page=<?php echo $i; ?>" class="btn btn-pagination <?php echo ($i == $current_page) ? 'active' : ''; ?>"><?php echo $i; ?></a>
    <?php endfor; ?>
    
    <a href="?entries=<?php echo $entries_per_page; ?>&page=<?php echo min($total_pages, $current_page + 1); ?>" class="btn btn-pagination <?php echo ($current_page >= $total_pages) ? 'disabled' : ''; ?>">Next</a>
</div>

<style>
/* --- Pagination Footer --- */
.pagination-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 15px;
    border-top: 1px solid #e9ecef;
    font-size: 14px;
}

.pagination-controls .btn-pagination {
    background-color: #fff;
    border: 1px solid #dee2e6;
    color: #007bff;
    padding: 6px 12px;
    margin-left: 5px;
    cursor: pointer;
    border-radius: 3px;
}

.pagination-controls .btn-pagination.active {
    background-color: #007bff;
    color: white;
    border-color: #007bff;
}

.pagination-controls .btn-pagination.disabled {
    color: #6c757d;
    cursor: not-allowed;
<<<<<<< HEAD
=======
    background-color: #e9ecef;
    border-color: #dee2e6;
>>>>>>> ec9862a7a43f832b7f954e87c30bf20b8f3bd755
}
</style>