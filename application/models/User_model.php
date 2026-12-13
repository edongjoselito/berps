<?php
class User_model extends CI_Model
{

    private $table = 'users';

    public function get_by_settings($settingsID)
    {
        return $this->db->get_where('users', ['settingsID' => $settingsID])->result();
    }

    public function get_by_settings_and_positions($settingsID, array $positions)
    {
        if (empty($positions)) {
            return $this->get_by_settings($settingsID);
        }

        return $this->db
            ->where('settingsID', $settingsID)
            ->where_in('position', $positions)
            ->get($this->table)
            ->result();
    }

    public function get_by_id($user_id)
    {
        return $this->db->get_where($this->table, ['user_id' => $user_id])->row();
    }

    public function get_by_id_and_settings($user_id, $settingsID)
    {
        return $this->db->get_where($this->table, [
            'user_id' => $user_id,
            'settingsID' => $settingsID,
        ])->row();
    }

    public function login_exists($login, $ignoreUserId = 0)
    {
        $this->db
            ->group_start()
            ->where('username', $login)
            ->or_where('email', $login)
            ->group_end();

        if ((int) $ignoreUserId > 0) {
            $this->db->where('user_id !=', (int) $ignoreUserId);
        }

        return $this->db->get($this->table)->row() !== null;
    }

    public function insert($data)
    {
        return $this->db->insert($this->table, $data);
    }

    public function update($user_id, $data)
    {
        return $this->db->where('user_id', $user_id)->update($this->table, $data);
    }

    public function update_for_settings($user_id, $settingsID, $data)
    {
        return $this->db
            ->where('user_id', $user_id)
            ->where('settingsID', $settingsID)
            ->update($this->table, $data);
    }

    public function delete($user_id)
    {
        return $this->db->delete($this->table, ['user_id' => $user_id]);
    }

    public function delete_for_settings($user_id, $settingsID)
    {
        return $this->db->delete($this->table, [
            'user_id' => $user_id,
            'settingsID' => $settingsID,
        ]);
    }

    public function get_user_password($username)
    {
        $this->db->select('password');
        $this->db->from('users'); // adjust if your table name is different
        $this->db->where('username', $username);
        $query = $this->db->get();

        return $query->row() ? $query->row()->password : null;
    }

    public function reset_userpassword($username, $new_password_hash)
    {
        $this->db->where('username', $username);
        return $this->db->update('users', ['password' => $new_password_hash]);
    }
}
