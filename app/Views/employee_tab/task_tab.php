<div class="tab-section" id="tab-tasks">
    <h2 class="heading">Task</h2>
    <article class="panel">
        <h3>My Trello Tasks</h3>
        <div class="task-controls mb-2 d-flex align-items-center gap-2">
            <input type="search" id="employeeTaskSearchInput" class="form-control form-control-sm" placeholder="Search tasks, assignees, projects..." style="min-width:220px; max-width:420px;" />
            <div class="ms-auto d-flex align-items-center gap-2">
                <label class="small text-muted mb-0">Rows</label>
                <select id="employeeTaskPageSize" class="form-select form-select-sm" style="width:80px;">
                    <option value="5">5</option>
                    <option value="8" selected>8</option>
                    <option value="12">12</option>
                </select>
            </div>
        </div>
        <div class="task-list-container card p-2" style="background:#fff; border:1px solid #eef2f7;" aria-live="polite">
            <div class="task-list" id="allTaskList">
                <div class="panel-empty">Loading Trello tasks...</div>
            </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-2">
            <div>
                <button type="button" id="employeeTaskPrev" class="btn btn-sm btn-outline-secondary">Prev</button>
                <button type="button" id="employeeTaskNext" class="btn btn-sm btn-outline-secondary">Next</button>
            </div>
            <div class="small text-muted" id="employeeTaskPageInfo">Page 1 of 1</div>
        </div>
    </article>
</div>
