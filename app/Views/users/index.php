<div class="row">
    <div class="col-lg-4">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title" id="formTitle">Add System User</h3>
            </div>
            <form method="post" action="<?= url('users/save') ?>" enctype="multipart/form-data"><?= csrf_field() ?>
                <input type="hidden" name="id" id="userId">
                <div class="card-body">
                    <div class="form-group"><label class="required">Full Name</label><input class="form-control" name="full_name" id="userName" required></div>
                    <div class="form-row">
                        <div class="form-group col-md-6"><label class="required">Username</label><input class="form-control" name="username" id="userUsername" required></div>
                        <div class="form-group col-md-6"><label>Phone</label><input class="form-control" name="phone" id="userPhone"></div>
                    </div>
                    <div class="form-group"><label class="required">Email</label><input type="email" class="form-control" name="email" id="userEmail" required></div>
                    <div class="form-row">
                        <div class="form-group col-md-7"><label class="required">Role</label>
                            <select class="form-control" name="role_id" id="userRole" required>
                                <?php foreach ($roles as $r): ?>
                                    <?php if (\App\Core\Auth::role() === 'super-administrator' || $r['slug'] !== 'super-administrator'): ?>
                                        <option value="<?= $r['id'] ?>" data-slug="<?= e($r['slug']) ?>"><?= e($r['name']) ?></option>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group col-md-5"><label>Status</label>
                            <select class="form-control" name="status" id="userStatus">
                                <option>Active</option>
                                <option>Inactive</option>
                                <option>Suspended</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group" id="departmentsGroup" style="display:none"><label>Managed Departments <small class="text-muted">(Manager only)</small></label>
                        <select multiple class="form-control" name="department_ids[]" id="userDepartments" style="min-height:90px">
                            <?php foreach ($departments as $d): ?><option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" id="passwordGroup"><label>Password <small class="text-muted" id="passwordHint">required for new users</small></label><input type="password" minlength="8" class="form-control" name="password"></div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="send_invite" id="sendInvite" value="1">
                        <label class="form-check-label" for="sendInvite">Invite by email (user sets password)</label>
                    </div>
                    <div class="form-group"><label>Photo</label><input type="file" class="form-control-file" name="photo" accept="image/png,image/jpeg,image/webp"></div>
                </div>
                <div class="card-footer">
                    <button class="btn btn-primary">Save User</button>
                    <button type="button" class="btn btn-light" onclick="resetUser()">Clear</button>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">Authorized Users</h3>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th class="text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <?php component('avatar', ['name' => $u['full_name'], 'src' => $u['photo'] ? upload_url($u['photo']) : null, 'size' => 36]); ?>
                                        <div class="ml-2"><strong><?= e($u['full_name']) ?></strong><br><small><?= e($u['email']) ?></small></div>
                                    </div>
                                </td>
                                <td><?= e($u['role_name']) ?></td>
                                <td><span class="badge badge-<?= badge_class($u['status']) ?>"><?= e($u['status']) ?></span></td>
                                <td><?= e($u['last_login'] ? date('d M Y h:i A', strtotime($u['last_login'])) : 'Never') ?></td>
                                <td class="text-right">
                                    <button class="btn btn-xs btn-warning" title="Edit" onclick='editUser(<?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'><i class="fas fa-edit"></i></button>
                                    <?php if ($u['status'] !== 'Active' || $u['invite_token']): ?>
                                        <form method="post" action="<?= url('users/invite') ?>" class="d-inline" data-confirm="Resend invitation to this user?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-xs btn-info" title="Resend invite"><i class="fas fa-envelope"></i></button></form>
                                    <?php endif; ?>
                                    <?php if (\App\Core\Auth::role() === 'super-administrator' && $u['id'] !== \App\Core\Auth::id()): ?>
                                        <form method="post" action="<?= url('users/delete') ?>" class="d-inline" data-confirm="Delete this system user?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-xs btn-danger" title="Delete"><i class="fas fa-trash"></i></button></form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php $pageScript = '<script>
function toggleDepartments(){ var o = userRole.options[userRole.selectedIndex]; departmentsGroup.style.display = (o && o.dataset.slug === "manager") ? "" : "none"; }
function togglePassword(){ passwordGroup.style.display = sendInvite.checked ? "none" : ""; }
function editUser(u){
    userId.value=u.id; userName.value=u.full_name; userUsername.value=u.username; userPhone.value=u.phone||""; userEmail.value=u.email; userRole.value=u.role_id; userStatus.value=u.status||"Active";
    [...userDepartments.options].forEach(o => o.selected = (u.department_ids||[]).includes(parseInt(o.value)));
    sendInvite.checked = !!u.invite_token;
    formTitle.textContent="Edit System User"; passwordHint.textContent="leave blank to keep current password";
    toggleDepartments(); togglePassword(); window.scrollTo({top:0,behavior:"smooth"});
}
function resetUser(){ userId.value=""; userName.value=""; userUsername.value=""; userPhone.value=""; userEmail.value=""; userStatus.value="Active"; [...userDepartments.options].forEach(o=>o.selected=false); sendInvite.checked=false; formTitle.textContent="Add System User"; passwordHint.textContent="required for new users"; toggleDepartments(); togglePassword(); }
userRole.addEventListener("change", toggleDepartments);
sendInvite.addEventListener("change", togglePassword);
</script>'; ?>