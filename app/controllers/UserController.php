<?php
/**
 * User Management Controller
 * Admin-only: full CRUD for system users
 */
class UserController extends BaseController
{
    private UserModel $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new UserModel();
    }

    // ─── List ──────────────────────────────────────────────────────────────
    public function index(): void
    {
        $filters = [
            'search'  => $this->get('search', ''),
            'role_id' => $this->get('role_id', ''),
            'status'  => $this->get('status', ''),
        ];

        $paginator = $this->model->paginate($this->currentPage(), $this->perPage(), $filters);
        $roles     = $this->model->getRoles();

        $this->view('settings.users.index', [
            'pageTitle'  => 'User Management',
            'breadcrumb' => ['User Management' => false],
            'paginator'  => $paginator,
            'roles'      => $roles,
            'filters'    => $filters,
        ]);
    }

    // ─── Create Form ───────────────────────────────────────────────────────
    public function create(): void
    {
        $this->view('settings.users.create', [
            'pageTitle'  => 'Create User',
            'breadcrumb' => ['User Management' => url('admin/users'), 'Create User' => false],
            'roles'      => $this->model->getRoles(),
        ]);
    }

    // ─── Store ─────────────────────────────────────────────────────────────
    public function store(): void
    {
        Csrf::validate();

        $data = $this->validate([
            'name'                  => 'required|min_length:2|max_length:100',
            'email'                 => 'required|email|unique:users,email',
            'phone'                 => 'required|phone',
            'role_id'               => 'required|exists:roles,id',
            'gender'                => 'required|in:male,female,other',
            'password'              => 'required|min_length:8|strong_password|confirmed',
            'password_confirmation' => 'required',
            'status'                => 'required|in:active,inactive',
        ]);

        // Handle photo upload
        $photo = null;
        if (!empty($_FILES['photo']['name'])) {
            $uploader = new FileUpload(ALLOWED_IMAGES);
            $photo    = $uploader->upload($_FILES['photo'], 'avatars', 'user');
            if ($uploader->hasErrors()) {
                Flash::error(implode(' ', $uploader->getErrors()));
                $this->back();
                return;
            }
        }

        $userId = $this->model->create([
            'role_id'  => $data['role_id'],
            'name'     => $data['name'],
            'email'    => $data['email'],
            'phone'    => $data['phone'],
            'password' => hashPassword($data['password']),
            'photo'    => $photo,
            'gender'   => $data['gender'],
            'status'   => $data['status'],
        ]);

        Audit::created('users', $userId, ['name' => $data['name'], 'email' => $data['email']]);
        Flash::success("User '{$data['name']}' created successfully.");
        $this->redirect(url('admin/users'));
    }

    // ─── Edit Form ─────────────────────────────────────────────────────────
    public function edit(string $id): void
    {
        $user = $this->model->findWithRole((int)$id);
        if (!$user) {
            Flash::error('User not found.');
            $this->redirect(url('admin/users'));
            return;
        }

        $this->view('settings.users.edit', [
            'pageTitle'  => 'Edit User',
            'breadcrumb' => ['User Management' => url('admin/users'), 'Edit User' => false],
            'user'       => $user,
            'roles'      => $this->model->getRoles(),
        ]);
    }

    // ─── Update ────────────────────────────────────────────────────────────
    public function update(string $id): void
    {
        Csrf::validate();
        $userId = (int)$id;

        $user = $this->model->findOrFail($userId);

        $rules = [
            'name'    => 'required|min_length:2|max_length:100',
            'email'   => "required|email|unique:users,email,{$userId}",
            'phone'   => 'required|phone',
            'role_id' => 'required|exists:roles,id',
            'gender'  => 'required|in:male,female,other',
            'status'  => 'required|in:active,inactive',
        ];

        // Only validate password if provided
        $newPassword = $this->post('new_password', '');
        if (!empty($newPassword)) {
            $rules['new_password']              = 'required|min_length:8|strong_password';
            $rules['new_password_confirmation'] = 'required|same:new_password';
        }

        $data = $this->validate($rules);

        // Handle photo upload
        $photo = $user['photo'];
        if (!empty($_FILES['photo']['name'])) {
            $uploader = new FileUpload(ALLOWED_IMAGES);
            $newPhoto = $uploader->upload($_FILES['photo'], 'avatars', 'user');
            if ($uploader->hasErrors()) {
                Flash::error(implode(' ', $uploader->getErrors()));
                $this->back();
                return;
            }
            // Delete old photo
            if ($photo) (new FileUpload())->delete($photo);
            $photo = $newPhoto;
        }

        $updateData = [
            'role_id' => $data['role_id'],
            'name'    => $data['name'],
            'email'   => $data['email'],
            'phone'   => $data['phone'],
            'photo'   => $photo,
            'gender'  => $data['gender'],
            'status'  => $data['status'],
        ];

        if (!empty($newPassword)) {
            $updateData['password'] = hashPassword($newPassword);
        }

        $this->model->update($userId, $updateData);

        Audit::updated('users', $userId,
            ['name' => $user['name'], 'email' => $user['email']],
            ['name' => $data['name'],  'email' => $data['email']]
        );

        Flash::success("User '{$data['name']}' updated successfully.");
        $this->redirect(url('admin/users'));
    }

    // ─── Delete ────────────────────────────────────────────────────────────
    public function destroy(string $id): void
    {
        Csrf::validate();
        $userId = (int)$id;

        // Cannot delete yourself
        if ($userId === $this->authId()) {
            Flash::error('You cannot delete your own account.');
            $this->back();
            return;
        }

        $user = $this->model->findOrFail($userId);
        $this->model->delete($userId);

        Audit::deleted('users', $userId, ['name' => $user['name'], 'email' => $user['email']]);
        Flash::success("User '{$user['name']}' deleted.");

        if ($this->isAjax()) {
            $this->json(['success' => true]);
            return;
        }
        $this->redirect(url('admin/users'));
    }

    // ─── Toggle Status ─────────────────────────────────────────────────────
    public function toggle(string $id): void
    {
        Csrf::validate();
        $userId = (int)$id;

        if ($userId === $this->authId()) {
            $this->json(['error' => 'You cannot deactivate your own account.'], 422);
            return;
        }

        $newStatus = $this->model->toggle($userId);
        Audit::log('toggled', 'users', $userId, ['new_status' => $newStatus]);

        Flash::success('User status updated.');
        $this->json(['success' => true, 'status' => $newStatus]);
    }
}
