<?php

if (!defined('ABSPATH'))
    die('Restricted Access');

class MJTC_table {

    public $isnew = false;
    public $columns = array();
    public $primarykey = '';
    public $tablename = '';

    /* The bookkeeping properties above: never table columns, never bindable. */
    private static $MJTC_internal = array('isnew', 'columns', 'primarykey', 'tablename');
    private static $MJTC_names_cache = array();

    function __construct($tbl, $MJTC_pk) {
        $this->tablename = majesticsupport::$_db->prefix . 'mjtc_support_' . $tbl;
        $this->primarykey = $MJTC_pk;
    }

    /*
     * The columns this table may write: the properties its class declares,
     * minus the bookkeeping ones. Taken from the class definition, not from the
     * object, so nothing bound at runtime can add to it.
     *
     * bind() is handed whole request arrays. Before this, a posted "columns",
     * "tablename" or "primarykey" key overwrote the matching property, and the
     * keys of $this->columns went into wpdb::update() as identifiers, which
     * wpdb does not escape: an SQL injection, and a way to aim the UPDATE at
     * any table.
     */
    protected function MJTC_columnNames() {
        $MJTC_class = get_class($this);
        if (!isset(self::$MJTC_names_cache[$MJTC_class])) {
            $MJTC_names = array();
            $MJTC_ref = new ReflectionClass($MJTC_class);
            foreach ($MJTC_ref->getProperties(ReflectionProperty::IS_PUBLIC) as $MJTC_prop) {
                $MJTC_k = $MJTC_prop->getName();
                if ($MJTC_prop->isStatic() || in_array($MJTC_k, self::$MJTC_internal, true) || !preg_match('/^[A-Za-z0-9_]+$/', $MJTC_k)) {
                    continue;
                }
                $MJTC_names[] = $MJTC_k;
            }
            self::$MJTC_names_cache[$MJTC_class] = $MJTC_names;
        }
        return self::$MJTC_names_cache[$MJTC_class];
    }

    /* $this->columns reduced to real, well-formed column names. */
    private function MJTC_safeColumns() {
        $MJTC_names = $this->MJTC_columnNames();
        $MJTC_safe = array();
        foreach ((array) $this->columns as $MJTC_k => $MJTC_v) {
            if (!is_string($MJTC_k) || !in_array($MJTC_k, $MJTC_names, true)) {
                continue;
            }
            // wpdb can only bind scalars; an array here was never a real value.
            if (!is_scalar($MJTC_v) && !is_null($MJTC_v)) {
                continue;
            }
            $MJTC_safe[$MJTC_k] = $MJTC_v;
        }
        return $MJTC_safe;
    }

    public function bind($MJTC_data) {
        if ((!is_array($MJTC_data)) || (empty($MJTC_data)))
            return false;
        if (isset($MJTC_data['id']) && !empty($MJTC_data['id'])) { // Edit case
            $this->isnew = false;
        } else { // New case
            $this->isnew = true;
        }
        $MJTC_result = $this->setColumns($MJTC_data);
        return $MJTC_result;
    }

    protected function setColumns($MJTC_data) {
        if ($this->isnew == true) { // new record insert
            $MJTC_array = get_object_vars($this);
            if(isset($MJTC_array['id'])){
                unset($MJTC_array['id']);
            }
            unset($MJTC_array['isnew']);
            unset($MJTC_array['primarykey']);
            unset($MJTC_array['tablename']);
            unset($MJTC_array['columns']);
            foreach ($MJTC_array AS $MJTC_k => $MJTC_v) {
                if (isset($MJTC_data[$MJTC_k])) {
                    $this->$MJTC_k = $MJTC_data[$MJTC_k];
                }
                $this->columns[$MJTC_k] = $this->$MJTC_k;
            }
        } else { // update record
            if (isset($MJTC_data[$this->primarykey])) {
                $MJTC_names = $this->MJTC_columnNames();
                foreach ($MJTC_data AS $MJTC_k => $MJTC_v) {
                    // Only declared columns: never columns/tablename/primarykey/isnew.
                    if (in_array($MJTC_k, $MJTC_names, true) && isset($this->$MJTC_k)) {
                        $this->$MJTC_k = $MJTC_v;
                        $this->columns[$MJTC_k] = $MJTC_v;
                    }
                }
            } else {
                return false; // record cannot be updated b/c of pk not exist
            }
        }
        return true;
    }

    function store() {
        // Whatever filled $this->columns, only real column names reach wpdb.
        $this->columns = $this->MJTC_safeColumns();
        // As WordPress does for posts: on a table that cannot hold emoji, wpdb
        // would refuse the whole record and the ticket or reply would be lost.
        foreach ($this->columns as $MJTC_k => $MJTC_v) {
            if (is_string($MJTC_v) && preg_match('/[\xF0-\xF4]/', $MJTC_v) && in_array(majesticsupport::$_db->get_col_charset($this->tablename, $MJTC_k), array('utf8', 'utf8mb3'), true)) {
                $this->columns[$MJTC_k] = wp_encode_emoji($MJTC_v);
            }
        }
        if ($this->isnew == true) { // new record store
            majesticsupport::$_db->insert($this->tablename, $this->columns);
            if (majesticsupport::$_db->last_error == null) {
                $this->{$this->primarykey} = majesticsupport::$_db->insert_id;
                $MJTC_id = majesticsupport::$_db->insert_id;
            } else {
                MJTC_includer::MJTC_getModel('systemerror')->addSystemError();
                return false;
            }
        } else { // record updated
            if (!isset($this->columns[$this->primarykey])) {
                return false;
            }
            majesticsupport::$_db->update($this->tablename, $this->columns, array($this->primarykey => $this->columns[$this->primarykey]));
            if (majesticsupport::$_db->last_error != null) {
                MJTC_includer::MJTC_getModel('systemerror')->addSystemError();
                return false;
            }
        }
        return true;
    }

    function update($MJTC_data) {
        $MJTC_result = $this->bind($MJTC_data);
        if ($MJTC_result == false) {
            return false;
        }
        $MJTC_result = $this->store();
        if ($MJTC_result == false) {
            return false;
        }
        return true;
    }

    function delete($MJTC_id) {
        if (!is_numeric($MJTC_id))
            return false;

        majesticsupport::$_db->delete($this->tablename, array($this->primarykey => $MJTC_id));
        if (majesticsupport::$_db->last_error == null) {
            return true;
        } else {
            MJTC_includer::MJTC_getModel('systemerror')->addSystemError();
            return false;
        }
    }

    function check() {
        return true;
    }

    function load($MJTC_id){
        if(!is_numeric($MJTC_id)) return false;
        $MJTC_query = "SELECT * FROM `".$this->tablename."` WHERE ".esc_sql($this->primarykey)." = ".esc_sql($MJTC_id);
        $MJTC_result = majesticsupport::$_db->get_row($MJTC_query);
        $MJTC_array = get_object_vars($this);
        unset($MJTC_array['isnew']);
        unset($MJTC_array['primarykey']);
        unset($MJTC_array['tablename']);
        unset($MJTC_array['columns']);
        foreach ($MJTC_array AS $MJTC_k => $MJTC_v) {
            if (isset($MJTC_result->$MJTC_k)) {
                $this->$MJTC_k = $MJTC_result->$MJTC_k;
            }
            $this->columns[$MJTC_k] = $this->$MJTC_k;
        }
        return true;
    }

}

?>
