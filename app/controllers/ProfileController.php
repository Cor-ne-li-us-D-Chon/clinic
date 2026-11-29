<?php
/**
 * Profile Controller
 * Any authenticated user can view/update their profile and change password
 */
class ProfileController extends BaseController
{
    private UserModel $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new UserModel();
    }

    // ─── Show Profile ──────────────────────────────────────────────────────
    public function show(): void
    {
        $user = $this->model->findWithRole($this->authId());

        // Recent activity for this user
        $recentActivity = [];
        try {
            $recentActivity = Database::select(
                "SELECT * FROM activity_logs WHERE user_id = ? ORDER BY created_at DESC LIMIT 10",
                [$this->authId()]
            );
        } catch (Throwable $e) {}

        $this->view('profile.show', [
            'pageTitle'      => 'My Profile',
            'breadcrumb'     => ['My Profile' => false],
            'profileUser'    => $user,
            'recentActivity' => $recentActivity,
        ]);
    }

    // ─── Update Profile ────────────────────────────────────────────────────
    public function update(): void
    {
        Csrf::validate();

        $userId = $this->authId();
        $data   = $this->validate([
            'name'   => 'required|min_length:2|max_length:100',
            'phone'  => 'required|phone',
            'gender' => 'required|in:male,female,other',
            'email'  => "required|email|unique:users,email,{$userId}",
        ]);

        $this->model->update($userId, [
            'name'   => $data['name'],
            'phone'  => $data['phone'],
            'gender' => $data['gender'],
            'email'  => $data['email'],
        ]);

        // Refresh session with updated user
        $fresh = $this->model->findWithRole($userId);
        Session::setUser($fresh);

        Audit::log('updated', 'profile', $userId);
        Flash::success('Profile updated successfully.');
        $this->redirect(url('profile'));
    }

    // ─── Change Password ───────────────────────────────────────────────────
    public function changePassword(): void
    {
        Csrf::validate();

        $userId      = $this->authId();
        $current     = $this->post('current_password', '');
        $newPassword = $this->post('new_password', '');
        $confirm     = $this->post('new_password_confirmation', '');

        $v = Validator::make(
            ['current_password' => $current, 'new_password' => $newPassword, 'new_password_confirmation' => $confirm],
            [
                'current_password'          => 'required',
                'new_password'              => 'required|min_length:8|strong_password|confirmed',
                'new_password_confirmation' => 'required',
            ]
        );

        if ($v->fails()) {
            foreach ($v->errors() as $err) Flash::error($err);
            $this->redirect(url('profile') . '#change-password');
            return;
        }

        $user = $this->model->find($userId);
        if (!verifyPassword($current, $user['password'])) {
            Flash::error('Current password is incorrect.');
            $this->redirect(url('profile') . '#change-password');
            return;
        }

        $this->model->updatePassword($userId, hashPassword($newPassword));

        Audit::log('password_changed', 'profile', $userId);
        Flash::success('Password changed successfully.');
        $this->redirect(url('profile'));
    }

    // ─── Update Avatar ─────────────────────────────────────────────────────
    public function updateAvatar(): void
    {
        Csrf::validate();

        if (empty($_FILES['avatar']['name'])) {
            Flash::error('Please select an image to upload.');
            $this->redirect(url('profile'));
            return;
        }

        $userId = $this->authId();
        $user   = $this->model->find($userId);

        $uploader = new FileUpload(ALLOWED_IMAGES, 2 * 1024 * 1024); // 2MB for avatars
        $photo    = $uploader->upload($_FILES['avatar'], 'avatars', 'avatar');

        if ($uploader->hasErrors()) {
            Flash::error(implode(' ', $uploader->getErrors()));
            $this->redirect(url('profile'));
            return;
        }

        // Delete old photo
        if (!empty($user['photo'])) {
            (new FileUpload())->delete($user['photo']);
        }

        $this->model->update($userId, ['photo' => $photo]);

        // Refresh session
        $fresh = $this->model->findWithRole($userId);
        Session::setUser($fresh);

        Audit::log('avatar_updated', 'profile', $userId);
        Flash::success('Profile photo updated.');
        $this->redirect(url('profile'));
    }
}
