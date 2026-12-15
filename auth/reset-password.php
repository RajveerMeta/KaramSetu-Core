<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../Database/db_config.php';

if (!empty($_SESSION['user_id'])) {
    redirectUserToHomeDashboard();
}

$tokenError = '';
$formError = '';
$token = trim((string) ($_GET['token'] ?? ''));
$tokenHash = '';
$reset = null;
$eligibleAccount = null;

if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
    $tokenError = 'Invalid or expired password reset link.';
} else {
    $tokenHash = hash('sha256', $token);

    $stmt = mysqli_prepare($con, "SELECT email FROM password_resets WHERE token_hash = ? AND expires_at > NOW() LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, 's', $tokenHash);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $reset = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);
    }

    if (!$reset) {
        $tokenError = 'Invalid or expired password reset link.';
    } else {
        $lookup = getPasswordResetEligibleAccount($con, $reset['email']);
        if ($lookup === null) {
            $tokenError = 'Unable to verify user account right now.';
        } elseif (!$lookup['eligible'] || !$lookup['account']) {
            $tokenError = $lookup['reason'] !== ''
                ? $lookup['reason']
                : 'This account is currently not eligible for a password reset.';
        } else {
            $eligibleAccount = $lookup['account'];
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenError === '') {
    $password = (string) ($_POST['new_password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    $validationError = validateStrongPasswordInput($password, $confirmPassword);
    if ($validationError !== '') {
        $formError = $validationError;
    } else {
        mysqli_begin_transaction($con);

        try {
            $stmt = mysqli_prepare($con, "SELECT id FROM password_resets WHERE token_hash = ? AND expires_at > NOW() FOR UPDATE");
            if (!$stmt) {
                throw new Exception('Unable to validate reset token.');
            }
            mysqli_stmt_bind_param($stmt, 's', $tokenHash);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $validToken = $result ? mysqli_fetch_assoc($result) : null;
            mysqli_stmt_close($stmt);

            if (!$validToken) {
                throw new Exception('Reset link has expired or already been used.');
            }

            $accountId = (int) $eligibleAccount['id'];
            $passwordHash = hashPassword($password);
            $stmt = mysqli_prepare($con, "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?");
            if (!$stmt) {
                throw new Exception('Unable to prepare password update.');
            }
            mysqli_stmt_bind_param($stmt, 'si', $passwordHash, $accountId);
            $updated = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            if (!$updated) {
                throw new Exception('Unable to update password.');
            }

            $delStmt = mysqli_prepare($con, "DELETE FROM password_resets WHERE LOWER(email) = LOWER(?) OR expires_at < NOW()");
            if ($delStmt) {
                mysqli_stmt_bind_param($delStmt, 's', $reset['email']);
                mysqli_stmt_execute($delStmt);
                mysqli_stmt_close($delStmt);
            }

            mysqli_commit($con);

            $_SESSION['reset_pw_success'] = 'Password reset successfully. Please login with your new password.';
            header('Location: ' . baseUrl('auth/login.php'));
            exit;
        } catch (Throwable $e) {
            mysqli_rollback($con);
            error_log('KarmaSetu ResetPassword error: ' . $e->getMessage());
            $tokenError = 'Unable to reset password. Please request a new reset link.';
        }
    }
}

ob_start();
?>

<div class="min-h-[calc(100vh-200px)] flex items-center justify-center px-4 py-16 sm:px-6 lg:px-8">
    <div class="max-w-md w-full bg-white p-8 sm:p-10 rounded-2xl shadow-sm border border-gold/20 relative overflow-hidden">

        <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 bg-gold/10 rounded-full blur-xl z-0 pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 -mb-4 -ml-4 w-24 h-24 bg-forest/5 rounded-full blur-xl z-0 pointer-events-none"></div>

        <div class="relative z-10">
            <h1 class="text-3xl font-serif font-bold text-forest text-center mb-2">
                Reset Password
            </h1>

            <p class="text-center text-charcoal-light text-sm mb-6">
                Create a new password for your KarmaSetu account.
            </p>

            <?php if ($tokenError !== ''): ?>
                <div class="mb-6 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm font-medium">
                    <?= e($tokenError) ?>
                </div>

                <a href="<?= baseUrl('auth/forgot-password.php') ?>"
                   class="w-full inline-flex justify-center py-3 px-4 rounded-full bg-forest text-white text-sm font-bold hover:bg-forest-dark transition-colors shadow-md">
                    Request New Reset Link
                </a>

            <?php else: ?>

                <?php if ($formError !== ''): ?>
                    <div class="mb-5 p-4 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm font-medium">
                        <?= e($formError) ?>
                    </div>
                <?php endif; ?>

                <form id="ResetPasswordForm" method="POST" action="<?= baseUrl('auth/reset-password.php?token=' . urlencode($token)) ?>" class="space-y-5 validation-form" novalidate>

                    <div>
                        <label for="new_password" class="block text-sm font-medium text-charcoal mb-1">
                            New Password
                        </label>
                        <div class="relative">
                            <input type="password" id="new_password" name="new_password" required minlength="8" maxlength="25"
                                   autocomplete="new-password"
                                   class="appearance-none block w-full px-4 py-3 pr-16 border border-charcoal/20 rounded-lg text-charcoal placeholder-charcoal/40 focus:outline-none focus:ring-1 focus:ring-gold focus:border-gold transition-colors sm:text-sm bg-ivory/30 focus:bg-white"
                                   placeholder="Enter new password"
                                   data-validate="required strongPassword">
                            <button type="button" data-toggle-target="new_password"
                                    class="toggle-pw-btn absolute inset-y-0 right-0 px-3 text-xs font-medium text-forest hover:text-gold transition-colors cursor-pointer">
                                Show
                            </button>
                        </div>
                        <p class="text-xs text-charcoal-light mt-1.5">
                            8&ndash;25 characters with uppercase, lowercase, number, and special character (@$!%*?&amp;).
                        </p>
                    </div>

                    <div>
                        <label for="confirm_password" class="block text-sm font-medium text-charcoal mb-1">
                            Confirm Password
                        </label>
                        <div class="relative">
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="8" maxlength="25"
                                   autocomplete="new-password"
                                   data-validate="required confirmPassword" data-password-id="new_password"
                                   class="appearance-none block w-full px-4 py-3 pr-16 border border-charcoal/20 rounded-lg text-charcoal placeholder-charcoal/40 focus:outline-none focus:ring-1 focus:ring-gold focus:border-gold transition-colors sm:text-sm bg-ivory/30 focus:bg-white"
                                   placeholder="Re-enter new password">
                            <button type="button" data-toggle-target="confirm_password"
                                    class="toggle-pw-btn absolute inset-y-0 right-0 px-3 text-xs font-medium text-forest hover:text-gold transition-colors cursor-pointer">
                                Show
                            </button>
                        </div>
                    </div>

                    <button type="submit" id="resetSubmitBtn"
                            class="w-full py-3 px-4 rounded-full bg-forest text-white text-sm font-bold hover:bg-forest-dark transition-all shadow-md hover:shadow-lg cursor-pointer">
                        Reset Password
                    </button>

                </form>

            <?php endif; ?>

            <div class="text-center mt-8 pt-6 border-t border-charcoal/10">
                <a href="<?= baseUrl('auth/login.php') ?>" class="text-sm text-forest hover:text-gold font-medium transition-colors">
                    &larr; Back to Login
                </a>
            </div>

        </div>
    </div>
</div>

<script>
$(document).ready(function () {
    $('.toggle-pw-btn').on('click', function () {
        var targetId = $(this).data('toggle-target');
        var input = $('#' + targetId);
        if (!input.length) return;
        var isHidden = input.attr('type') === 'password';
        input.attr('type', isHidden ? 'text' : 'password');
        $(this).text(isHidden ? 'Hide' : 'Show');
    });

    $('#ResetPasswordForm').on('submit', function (e) {
        var btn = $('#resetSubmitBtn');
        setTimeout(function () {
            if (!e.isDefaultPrevented()) {
                btn.prop('disabled', true).text('Resetting...');
            }
        }, 0);
    });
});
</script>

<?php
$content = ob_get_clean();
require_once __DIR__ . '/../includes/layouts/main.php';
?>
