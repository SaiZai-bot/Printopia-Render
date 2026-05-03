<div class="tab-section active" id="tab-overview">
    <h2 class="heading">Dashboard Overview</h2>

    <div class="stats">
        <article class="card task">
            <div>
                <h5>Task</h5>
                <strong id="taskCount">0</strong>
            </div>
            <span class="icon">✎</span>
        </article>

        <article class="card completed">
            <div>
                <h5>Checks Completed</h5>
                <strong id="completedTaskCount">0</strong>
            </div>
            <span class="icon">✔</span>
        </article>

        <article class="card notification">
            <div>
                <h5>Notifications</h5>
                <strong id="notificationCount">0</strong>
            </div>
            <span class="icon">🔔</span>
        </article>
    </div>

    <div class="panels">
        <article class="panel">
            <h3 id="pendingTaskHeading">Pending Task (0)</h3>
            <div class="task-list" id="pendingTaskList">
                <div class="panel-empty">Loading Trello tasks...</div>
            </div>
        </article>

        <article class="panel">
            <h3 id="completedTaskHeading">Completed Task (0)</h3>
            <div class="task-list" id="doneTaskList">
                <div class="panel-empty">Loading completed tasks...</div>
            </div>
        </article>
    </div>
</div>
