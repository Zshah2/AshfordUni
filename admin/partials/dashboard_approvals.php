<?php
$approvalRows = [];
$approvalError = false;

try {
    $approvalRows = all_rows($pdo, "
        SELECT r.*,
               CONCAT_WS(' ', u.first_Name, u.last_Name) AS requester_name,
               CONCAT_WS(' ', st.first_Name, st.last_Name) AS student_name,
               cs.course_ID,
               c.course_Name,
               s.semester_Name
        FROM Final_Grade_Correction_Request r
        LEFT JOIN User u ON u.user_ID = r.requested_By
        LEFT JOIN User st ON st.user_ID = r.student_ID
        LEFT JOIN Course_Section cs ON cs.CRN = r.CRN
        LEFT JOIN Course c ON c.course_ID = cs.course_ID
        LEFT JOIN Semester s ON s.semester_ID = cs.semester_ID
        ORDER BY r.created_At DESC, r.request_ID DESC
    ");
} catch (Throwable $error) {
    $approvalError = true;
    error_log($error->getMessage());
}

$approvalCounts = [
    'Pending' => 0,
    'Approved' => 0,
    'Rejected' => 0
];

foreach ($approvalRows as $request) {
    $status = $request['status'];
    if (isset($approvalCounts[$status])) {
        $approvalCounts[$status]++;
    }
}
?>

<style>
.ao-approvals .approval-counts {
    display:grid;
    grid-template-columns:repeat(4,minmax(0,1fr));
    gap:10px;
    margin:10px 0 14px;
}
.ao-approvals .approval-count {
    border:1px solid #dce5f0;
    border-radius:8px;
    padding:10px 14px;
    background:#fff;
    cursor:pointer;
    text-align:left;
}
.ao-approvals .approval-count strong {
    display:block;
    font-size:23px;
    color:#112f60;
}
.ao-approvals .approval-count.active {
    border-color:#185b99;
    background:#f0f6fc;
}
.ao-approvals th,
.ao-approvals td {
    padding:7px 9px;
    font-size:13px;
    vertical-align:middle;
}
.ao-approvals .approval-filters {
    display:flex;
    gap:8px;
    margin-bottom:10px;
}
.ao-approvals input,
.ao-approvals select {
    padding:7px 10px;
    border:1px solid #d0d5dd;
    border-radius:6px;
}
.ao-approvals input {flex:1;min-width:0}
.ao-approvals .approval-empty {
    padding:18px;
    text-align:center;
    color:#536783;
}
.ao-approvals [hidden] {
    display:none!important;
}
.ao-approvals dialog {
    width:min(600px,90vw);
    border:1px solid #dce5f0;
    border-radius:12px;
    padding:24px;
}
.ao-approvals dialog::backdrop {
    background:rgba(15,23,42,.45);
}
.ao-approvals dialog dt {
    color:#536783;
    font-size:13px;
}
.ao-approvals dialog dd {
    margin:3px 0 12px;
    overflow-wrap:anywhere;
    white-space:pre-wrap;
}
</style>

<section class="ao-card ao-approvals"
         id="dashboard-approvals">

    <div class="ao-term">
        <h3>University Approvals</h3>
        <span class="ao-tag">
            <?= $approvalError
                ? 'Unavailable'
                : number_format($approvalCounts['Pending']) . ' pending' ?>
        </span>
    </div>

    <?php if ($approvalError): ?>
        <p>Approval requests could not be loaded.</p>
    <?php else: ?>

    <div class="approval-counts">
        <?php foreach ([
            'Pending' => $approvalCounts['Pending'],
            'Approved' => $approvalCounts['Approved'],
            'Rejected' => $approvalCounts['Rejected'],
            'All' => count($approvalRows)
        ] as $label => $count): ?>

        <button type="button"
                class="approval-count <?= $label === 'Pending' ? 'active' : '' ?>"
                data-approval-status="<?= e($label) ?>">
            <?= e($label) ?>
            <strong><?= number_format($count) ?></strong>
        </button>

        <?php endforeach; ?>
    </div>

    <div class="approval-filters">
        <input type="search"
               id="approval-search"
               aria-label="Search approval requests"
               placeholder="Search request ID, student, faculty or CRN">

        <select id="approval-type" aria-label="Request type">
            <option value="">All Request Types</option>
            <option value="Midterm Grade Update">
                Midterm Grade Update
            </option>
            <option value="Final Grade Update">
                Final Grade Update
            </option>
        </select>
    </div>

    <div class="table-wrap" style="overflow-x:auto">
        <table data-as-ui-ready="1"
               data-ashford-enhanced="1">

            <thead>
                <tr>
                    <th>Request ID</th>
                    <th>Request Type</th>
                    <th>Requested By</th>
                    <th>Student ID</th>
                    <th>CRN</th>
                    <th>Submitted</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($approvalRows as $r):
                $requestType = $r['grade_component'] . ' Grade Update';
                $dialogID = 'approval-request-' . (int)$r['request_ID'];
            ?>

                <tr data-approval-row
                    data-status="<?= e($r['status']) ?>"
                    data-type="<?= e($requestType) ?>"
                    data-search="<?= e(implode(' ', [
                        $r['request_ID'],
                        $r['requester_name'],
                        $r['requested_By'],
                        $r['student_name'],
                        $r['student_ID'],
                        $r['CRN'],
                        $r['course_ID']
                    ])) ?>">

                    <td><?= (int)$r['request_ID'] ?></td>
                    <td><?= e($requestType) ?></td>
                    <td><?= e($r['requester_name'] ?? '') ?></td>
                    <td><?= (int)$r['student_ID'] ?></td>
                    <td><?= (int)$r['CRN'] ?></td>
                    <td><?= e($r['created_At']) ?></td>
                    <td><?= e($r['status']) ?></td>
                    <td>
                        <button type="button"
                                class="btn small"
                                data-review-dialog="<?= e($dialogID) ?>">
                            <?= $r['status'] === 'Pending'
                                ? 'Review' : 'View' ?>
                        </button>
                    </td>
                </tr>

            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="approval-empty" id="approval-empty" hidden>
        No pending approvals.
    </p>

    <?php foreach ($approvalRows as $r): ?>
    <dialog id="approval-request-<?= (int)$r['request_ID'] ?>">
        <h3>Approval Request #<?= (int)$r['request_ID'] ?></h3>

        <dl>
            <dt>Request Type</dt>
            <dd><?= e($r['grade_component']) ?> Grade Update</dd>

            <dt>Requested By</dt>
            <dd><?= e($r['requester_name'] ?? '') ?>
                (<?= (int)$r['requested_By'] ?>)</dd>

            <dt>Student</dt>
            <dd><?= e($r['student_name'] ?? '') ?>
                (<?= (int)$r['student_ID'] ?>)</dd>

            <dt>Course / CRN / Semester</dt>
            <dd><?= e($r['course_ID'] ?? '') ?>
                — <?= e($r['course_Name'] ?? '') ?>
                / <?= (int)$r['CRN'] ?>
                / <?= e($r['semester_Name'] ?? '') ?></dd>

            <dt>Original Grade</dt>
            <dd><?= e($r['original_Grade'] ?? '') ?></dd>

            <dt>Requested Grade</dt>
            <dd><?= $r['requested_action'] === 'Remove'
                ? 'Remove grade'
                : e($r['requested_grade'] ?? '') ?></dd>

            <dt>Reason</dt>
            <dd><?= e($r['reason']) ?></dd>

            <dt>Status</dt>
            <dd><?= e($r['status']) ?></dd>

            <?php if ($r['status'] !== 'Pending'): ?>
                <dt>Reviewed By</dt>
                <dd><?= (int)$r['reviewed_By'] ?></dd>

                <dt>Reviewed At</dt>
                <dd><?= e($r['reviewed_At'] ?? '') ?></dd>

                <dt>Review Notes</dt>
                <dd><?= e($r['review_notes'] ?? '') ?></dd>
            <?php endif; ?>
        </dl>

        
<?php if ($r['status'] === 'Pending' && $ashfordAdminLevel === 1): ?>

    <form method="post"
          action="actions/grade_correction_request_review.php"
          class="approval-decision-form">

        <?= csrf_field() ?>

        <input type="hidden" name="request_id"
               value="<?= (int)$r['request_ID'] ?>">

        <input type="hidden" name="semester_id"
               value="<?= (int)$dashboardSemesterID ?>">

        <input type="hidden" name="return_to"
               value="dashboard">

        <label for="approval-note-<?= (int)$r['request_ID'] ?>">
            Administrator Review Notes
        </label>

        <textarea
            id="approval-note-<?= (int)$r['request_ID'] ?>"
            name="review_notes"
            maxlength="500"
            rows="3"
            placeholder="Optional for approval; required for rejection."
            style="width:100%;box-sizing:border-box;margin:8px 0 12px;padding:10px;border:1px solid #cbd5e1;border-radius:6px"
        ></textarea>

        <div style="display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap">

            <button type="button"
                    class="btn light"
                    onclick="this.closest('dialog').close()">
                Cancel
            </button>

            <button type="submit"
                    name="decision"
                    value="reject"
                    class="btn"
                    style="background:#fff;color:#b42318;border:1px solid #b42318"
                    onclick="return ashfordReviewDecision(this)">
                Reject
            </button>

            <?php if (
                in_array($r['grade_component'], ['Midterm','Final'], true)
                && in_array($r['requested_action'], ['Change','Remove'], true)
                && trim((string)$r['original_Grade']) !== ''
                && (
                    $r['requested_action'] === 'Remove'
                    || array_key_exists(
                        strtoupper(trim((string)$r['requested_grade'])),
                        grade_point_scale()
                    )
                )
            ): ?>

                <button type="submit"
                        name="decision"
                        value="approve"
                        class="btn"
                        onclick="return ashfordReviewDecision(this)">
                    Approve
                </button>

            <?php else: ?>
                <span style="color:#b42318;font-size:12px">
                    Incomplete request — approval unavailable.
                </span>
            <?php endif; ?>

        </div>
    </form>

<?php else: ?>

    <?php if ($r['status'] === 'Pending'): ?>
        <p style="color:#64748b;font-size:13px">
            Read-only access. You cannot process this request.
        </p>
    <?php endif; ?>

    <form method="dialog">
        <button class="btn light">Close</button>
    </form>

<?php endif; ?>

    </dialog>
    <?php endforeach; ?>

    <?php endif; ?>
</section>

<script>
(() => {
    const root = document.getElementById('dashboard-approvals');
    if (!root) return;

    const search = root.querySelector('#approval-search');
    const type = root.querySelector('#approval-type');
    const empty = root.querySelector('#approval-empty');

    if (!search || !type || !empty) return;

    let status = 'Pending';

    function filterRequests() {
        let visible = 0;
        const query = search.value.trim().toLowerCase();

        root.querySelectorAll('[data-approval-row]').forEach(row => {
            const matches =
                (status === 'All' || row.dataset.status === status) &&
                (!type.value || row.dataset.type === type.value) &&
                row.dataset.search.toLowerCase().includes(query);

            row.hidden = !matches;
            if (matches) visible++;
        });

        empty.hidden = visible !== 0;
        empty.textContent =
            status === 'Pending' && !query && !type.value
                ? 'No pending approvals.'
                : 'No matching approval requests.';
    }

    root.querySelectorAll('[data-approval-status]').forEach(button => {
        button.addEventListener('click', () => {
            status = button.dataset.approvalStatus;

            root.querySelectorAll('[data-approval-status]').forEach(b => {
                b.classList.toggle('active', b === button);
            });

            filterRequests();
        });
    });

    root.querySelectorAll('[data-review-dialog]').forEach(button => {
        button.addEventListener('click', () => {
            document.getElementById(
                button.dataset.reviewDialog
            )?.showModal();
        });
    });

    search.addEventListener('input', filterRequests);
    type.addEventListener('change', filterRequests);

    filterRequests();
})();
</script>

<script>
function ashfordReviewDecision(button) {
    const form = button.closest('form');
    const notes = form.querySelector('[name="review_notes"]');

    if (button.value === 'reject' && !notes.value.trim()) {
        notes.setCustomValidity('Enter a reason for rejecting this request.');
        notes.reportValidity();
        notes.focus();
        return false;
    }

    notes.setCustomValidity('');

    return confirm(
        button.value === 'approve'
            ? 'Approve this request and update the official grade?'
            : 'Reject this request?'
    );
}

document.querySelectorAll(
    '.approval-decision-form textarea'
).forEach(field => {
    field.addEventListener('input', () => {
        field.setCustomValidity('');
    });
});
</script>
