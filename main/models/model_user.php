<?php
class User_Model
{
    public function getEmpty()
    {
        $user = array(
            'id' => '',
            'name_user' => '',
            'type_user' => '',
            'active' => ''
        );
        return $user;
    }

    public function getById($id)
    {
        $query =
            "SELECT *
             FROM users
             WHERE id = $id ";

        $con = new Connection();
        $result = $con->execute_query($query);

        if (mysqli_num_rows($result) > 0)
            return mysqli_fetch_all($result, MYSQLI_ASSOC)[0];
        else
            return null;
    }

    //------------------------------------------------------------------
    public function getValidatedByLoginByPassword($login, $password)
    {
        if (empty($login))
            return null;

        $con = new Connection();
        $login = $con->getRealEscapeString($login);
        $password = $con->getRealEscapeString($password);

        $query =
            "SELECT *
             FROM users
             WHERE name_user = '$login'";

        $result = $con->execute_query($query);

        if (mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_all($result, MYSQLI_ASSOC)[0];
            if (empty($user['password_user']) && empty($password))
                return $user;
            else if ($this->_equalPasswords($password, $user['password_user'], base64_decode($user['salt_user'])))
                return $user;
            else
                return null;
        } else
            return null;
    }

    public function updateLastConnection($idUser)
    {
        $idUser = (int) $idUser;
        if ($idUser <= 0) {
            return false;
        }

        $con = new Connection();
        return $con->execute_query(
            "UPDATE users SET last_connection = CURRENT_TIMESTAMP WHERE id = $idUser"
        );
    }

    private function _equalPasswords($userInputPassword, $userStoredPassword, $salt)
    {
        if (strcmp($userStoredPassword, $this->_getEncryptPassword($userInputPassword, $salt)) == 0)
            return true;

        return false;
    }

    private function _getSalt()
    {
        //return mcrypt_create_iv(30);
        return random_bytes(30);
    }

    private function _getEncryptPassword($password, $salt)
    {
        return hash('sha256', $salt . $password);
    }

    function updatePassword($idUser, $newPassword)
    {
        $con = new Connection();
        $newPassword = $con->getRealEscapeString($newPassword);

        $salt = $this->_getSalt();
        $encryptedPassword = $this->_getEncryptPassword($newPassword, $salt);

        $query =
            "UPDATE users
             SET password_user = '$encryptedPassword',
                salt_user = '" . base64_encode($salt) . "'
            WHERE id = $idUser";

        return $con->execute_query($query);
    }
    //------------------------------------------------------------------
    public function getByNameExceptId($name, $exceptId = '')
    {
        $con = new Connection();
        $name = $con->getRealEscapeString($name);

        $where = '';
        if (!empty($exceptId))
            $where = " AND id <> $exceptId ";

        $query =
            "SELECT *
             FROM user
             WHERE name_user = '$name'
             $where ";

        $con = new Connection();
        $result = $con->execute_query($query);

        if (mysqli_num_rows($result) > 0)
            return mysqli_fetch_all($result, MYSQLI_ASSOC)[0];
        else
            return null;
    }

    public function getAllByType($type)
    {
        $query =
            "SELECT *
             FROM users
             WHERE type_user = '$type'
             ORDER BY date_create ASC
             ";

        $con = new Connection();
        return mysqli_fetch_all($con->execute_query($query), MYSQLI_ASSOC);
    }

    public function getAll($limit = 9999, $offset = 0)
    {
        $query =
            "SELECT *
             FROM user
             ORDER BY name_user
             LIMIT $limit
             OFFSET $offset ORDER BY date_create ASC";

        $con = new Connection();
        return mysqli_fetch_all($con->execute_query($query), MYSQLI_ASSOC);
    }

    public function search($search, $limit = 9999, $offset = 0)
    {
        $query =
            "SELECT *
             FROM users
             WHERE name_user LIKE '%$search%'
             ORDER BY name_user
             LIMIT $limit
             OFFSET $offset";

        $con = new Connection();
        return mysqli_fetch_all($con->execute_query($query), MYSQLI_ASSOC);
    }

    public function save($fullname, $name_user, $password)
    {
        $con = new Connection();
        $name_user = $con->getRealEscapeString($name_user);
        $fullname = $con->getRealEscapeString($fullname);
        $password = $con->getRealEscapeString($password);

        $salt = $this->_getSalt();
        $encryptedPassword = $this->_getEncryptPassword($password, $salt);


        $query =
            "INSERT INTO `users` (`id`, `full_name`, `name_user`, `password_user`, `salt_user`, `type_user`, `date_create`, `active`)
            VALUES (NULL, '$fullname', '$name_user', '$encryptedPassword', '" . base64_encode($salt) . "', 'CLIENTE', current_timestamp(), '1')";

        if ($con->execute_query($query))
            return $con->getLastInsertedID();
        return false;
    }

    public function update($id, $full_name, $name_user, $active)
    {
        $con = new Connection();
        $full_name = $con->getRealEscapeString($full_name);
        $name_user = $con->getRealEscapeString($name_user);
        $active = $con->getRealEscapeString($active);

        $query =
            "UPDATE users
             SET full_name       = '$full_name',
                 name_user       = '$name_user',
                 active      = '$active'
            WHERE id = $id";

        return $con->execute_query($query);
    }
    public function updateEmail($email, $idUsuario){
        $con = new Connection();
        $email = $con->getRealEscapeString($email);
        $idUsuario = (int) $idUsuario;

         $query = "UPDATE users
                   SET email_user = '$email'
                   WHERE id = $idUsuario";

        return $con->execute_query($query);

    }

    public function updateProfile(int $idUser, string $nameUser, ?string $email): bool
    {
        $idUser = (int) $idUser;
        if ($idUser <= 0) {
            return false;
        }

        $con = new Connection();
        $nameUser = $con->getRealEscapeString($nameUser);
        $emailSql = $email === null || trim($email) === ''
            ? 'NULL'
            : "'" . $con->getRealEscapeString($email) . "'";

        $existing = $con->execute_query(
            "SELECT id FROM users WHERE name_user = '$nameUser' AND id <> $idUser LIMIT 1"
        );
        if (!$existing || mysqli_num_rows($existing) > 0) {
            return false;
        }

        return (bool) $con->execute_query(
            "UPDATE users SET name_user = '$nameUser', email_user = $emailSql WHERE id = $idUser"
        );
    }

    public function delete($id)
    {
        $query = "DELETE FROM users WHERE id = $id ";

        $con = new Connection();
        return $con->execute_query($query);
    }

    public function verifyPassword($idUser, $currentPassword)
    {
        $user = $this->getById((int) $idUser);
        if (!$user) {
            return false;
        }
        if (empty($user['password_user'])) {
            return false;
        }

        $calculated = $this->_getEncryptPassword(
            $currentPassword,
            base64_decode($user['salt_user'])
        );

        return hash_equals($user['password_user'], $calculated);
    }
    public function validarContrasena($pass) {
        $faltan = [];

        if (strlen($pass) < 8) {
            $faltan[] = 'Al menos 8 caracteres.';
        }

        if (!preg_match('/[A-Z]/', $pass)) {
            $faltan[] = 'Al menos una mayúscula.';
        }

        if (!preg_match('/\d/', $pass)) {
            $faltan[] = 'Al menos un número.';
        }

        if (!preg_match('/[!@#$%&*_\-.?]/', $pass)) {
            $faltan[] = 'Al menos un carácter especial (!@#$%&*_-.?).';
        }

        return $faltan;
    }

}
