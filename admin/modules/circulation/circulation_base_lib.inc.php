<?php
/**
 * Copyright (C) 2007,2008  Arie Nugraha (dicarve@yahoo.com)
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301  USA
 *
 */

/* CIRCULATION BASE LIBRARY */

// be sure that this file not accessed directly
if (INDEX_AUTH != 1) {
    die("can not access this file directly");
}

// define some circulation/loan status
define('LOAN_LIMIT_REACHED', 1);
define('ITEM_NOT_FOUND', 2);
define('ITEM_SESSION_ADDED', 3);
define('ITEM_UNAVAILABLE', 4);
define('TRANS_FLUSH_ERROR', 5);
define('TRANS_FLUSH_SUCCESS', 6);
define('LOAN_NOT_PERMITTED', 7);
define('LOAN_NOT_PERMITTED_PENDING', 8);
define('ITEM_LOAN_FORBID', 9);
define('ITEM_RESERVED', 10);

require_once SB.'plugins/yspp_layanan/Transaksi.php';

class circulation extends member
{
    protected $loan_limit = 0;
    protected $loan_periode = 0;
    protected $reborrow_limit = 0;
    protected $fine_each_day = 0;
    protected $item_loan_rules = 0;
    protected $overdue_days = 0;
    protected $grace_periode = 0;
    public $holiday_dayname = array('Sun');
    public $holiday_date = array();
    public $loan_have_overdue = false;
    public $ignore_holidays_fine_calc = '';
    public $error = '';

    /**
     * class constructor
     * @param   object  $obj_db
     * @param   string  $str_member_id
     * @return  void
     **/
    public function __construct($obj_db, $str_member_id)
    {
        parent::__construct($obj_db, $str_member_id);
        $this->loan_limit = intval($this->member_type_prop['loan_limit']);
        $this->loan_periode = intval($this->member_type_prop['loan_periode']);
        $this->reborrow_limit = intval($this->member_type_prop['reborrow_limit']);
        $this->fine_each_day = intval($this->member_type_prop['fine_each_day']);
        $this->grace_periode = intval($this->member_type_prop['grace_periode']);
    }


    /*
     * Set complex loan rules
     * @return  void
     **/
    public function setLoanRules($int_coll_type = 0, $int_gmd_id = 0)
    {
        // if the collection type and gmd is not specified
        // get from the membership type directly
        if (!$int_coll_type AND !$int_gmd_id) {
            return;
        }

        $ctype_string = '';
        if ($int_coll_type) {
            $ctype_string .= ' AND coll_type_id='.intval($int_coll_type).' ';
        }
        $gmd_string = '';
        if ($int_gmd_id) {
            $gmd_string .= ' AND gmd_id='.intval($int_gmd_id).' ';
        }

        // get the data from the loan rules table
        $_loan_rules_q = $this->obj_db->query("SELECT * FROM mst_loan_rules
            WHERE member_type_id=".intval($this->member_type_id)." $ctype_string $gmd_string");
        // check if the loan rules exists
        if ($_loan_rules_q->num_rows > 0) {
            $_loan_rules_d = $_loan_rules_q->fetch_assoc();
            $this->loan_limit = $_loan_rules_d['loan_limit'];
            $this->loan_periode = $_loan_rules_d['loan_periode'];
            $this->reborrow_limit = $_loan_rules_d['reborrow_limit'];
            $this->fine_each_day = $_loan_rules_d['fine_each_day'];
            $this->grace_periode = $_loan_rules_d['grace_periode'];
            $this->item_loan_rules = $_loan_rules_d['loan_rules_id'];
        } else {
            // get data from the loan rules table with collection type specified but GMD not specified
            $_loan_rules_q = $this->obj_db->query("SELECT * FROM mst_loan_rules
                WHERE member_type_id=".intval($this->member_type_id)." $ctype_string");
            // check if the loan rules exists
            if ($_loan_rules_q->num_rows > 0) {
                $_loan_rules_d = $_loan_rules_q->fetch_assoc();
                $this->loan_limit = $_loan_rules_d['loan_limit'];
                $this->loan_periode = $_loan_rules_d['loan_periode'];
                $this->reborrow_limit = $_loan_rules_d['reborrow_limit'];
                $this->fine_each_day = $_loan_rules_d['fine_each_day'];
                $this->grace_periode = $_loan_rules_d['grace_periode'];
                $this->item_loan_rules = $_loan_rules_d['loan_rules_id'];
            } else {
                // get data from the loan rules table with GMD specified but collection type not specified
                $_loan_rules_q = $this->obj_db->query("SELECT * FROM mst_loan_rules
                    WHERE member_type_id=".intval($this->member_type_id)." $gmd_string");
                // check if the loan rules exists
                if ($_loan_rules_q->num_rows > 0) {
                    $_loan_rules_d = $_loan_rules_q->fetch_assoc();
                    $this->loan_limit = $_loan_rules_d['loan_limit'];
                    $this->loan_periode = $_loan_rules_d['loan_periode'];
                    $this->reborrow_limit = $_loan_rules_d['reborrow_limit'];
                    $this->fine_each_day = $_loan_rules_d['fine_each_day'];
                    $this->grace_periode = $_loan_rules_d['grace_periode'];
                    $this->item_loan_rules = $_loan_rules_d['loan_rules_id'];
                }
            }
        }
        // destroy query object
        unset($_loan_rules_q);
    }


    /**
     * Add item to loan session
     * @param   string  $str_item_code
     * @param   boolean $bool_ignore_rules
     * @return  void
     **/
    public function addLoanSession($str_item_code, $bool_ignore_rules = false)
    {
        // you cant borrow any collection if your membership is expired or in pending state
        if ($this->is_expire) {
            return LOAN_NOT_PERMITTED;
        }
        if ($this->is_pending) {
            return LOAN_NOT_PERMITTED_PENDING;
        }
        $_q = $this->obj_db->execute_query("SELECT b.title, i.coll_type_id,
            b.gmd_id, ist.no_loan, i.item_code, ct.coll_type_name, ml.location_id AS lokasi_ada
            FROM item i JOIN biblio b ON b.biblio_id=i.biblio_id
            LEFT JOIN mst_location ml ON ml.location_id=i.location_id
            LEFT JOIN mst_coll_type ct ON ct.coll_type_id=i.coll_type_id
            LEFT JOIN mst_item_status ist ON i.item_status_id=ist.item_status_id
            WHERE i.item_code=?", [$str_item_code]);
        if ($_d = $_q->fetch_row()) {
            // Gunakan kode asli meski urutan huruf besar dan kecil berbeda.
            $str_item_code = $_d[4];
            $active = $this->obj_db->execute_query(
                'SELECT 1 FROM loan WHERE item_code=? AND is_lent=1 AND is_return=0 LIMIT 1', [$str_item_code]);
            if (isset($_SESSION['temp_loan'][$str_item_code]) || $active->num_rows) {
                return ITEM_UNAVAILABLE;
            }
            if (!$_d[5] || !$_d[6] || (int)$_d[3] || in_array(strtolower(trim((string)$_d[5])), ['referensi','reference'], true)) {
                return ITEM_LOAN_FORBID;
            }
            $pesan = $this->obj_db->execute_query(
                'SELECT member_id FROM reserve WHERE item_code=? ORDER BY reserve_date ASC LIMIT 1', [$str_item_code])->fetch_row();
            if ($pesan && $pesan[0] !== $this->member_id && $bool_ignore_rules !== ITEM_RESERVED) {
                return ITEM_RESERVED;
            }
            // loan date
            $_loan_date = date('Y-m-d');
            // set loan rules
            self::setLoanRules($_d[1], $_d[2]);
            // calculate due date
            $_due_date = simbio_date::getNextDate($this->loan_periode, $_loan_date);
            $_due_date = simbio_date::getNextDateNotHoliday($_due_date, $this->holiday_dayname, $this->holiday_date);
            // check if due date is not more than member expiry date
            $_expiry_date_compare = simbio_date::compareDates($_due_date, $this->expire_date);
            if ($_expiry_date_compare != $this->expire_date) {
                $_due_date = $this->expire_date;
            }
            $_curr_loan_num = count(parent::getItemLoan($this->item_loan_rules));
            $_curr_session_loan_num = count($_SESSION['temp_loan']);
            // get number of temporay loan session for specific loan rules
            if ($this->item_loan_rules) {
                $_curr_session_loan_num = 0;
                foreach ($_SESSION['temp_loan'] as $loan_session_item) {
                    if ($loan_session_item['loan_rules_id'] == $this->item_loan_rules) {
                        $_curr_session_loan_num++;
                    }
                }
            }

            if ($bool_ignore_rules === LOAN_LIMIT_REACHED || $this->loan_limit > ($_curr_loan_num + $_curr_session_loan_num)) {
                $_SESSION['temp_loan'][$str_item_code] = [
                    'item_code' => $str_item_code, 'loan_rules_id' => $this->item_loan_rules,
                    'title' => $_d[0], 'loan_date' => $_loan_date, 'due_date' => $_due_date,
                    'ys_override' => (int)$bool_ignore_rules
                ];
                return ITEM_SESSION_ADDED;
            } else {
                return LOAN_LIMIT_REACHED;
            }
        } else {
            return ITEM_NOT_FOUND;
        }
    }


    /**
     * Remove item from loan session
     * @param   string  $str_item_code
     * @return  void
     **/
    public function removeLoanSession($str_item_code)
    {
        unset($_SESSION['temp_loan'][$str_item_code]);
    }


    /**
     * Return an item from loan session
     * @param   integer $int_loan_id
     * @return  integer/boolean
     **/
    public $pinjamanLain = false;
    public $dendaKembali = false;

    public function returnItem($int_loan_id, $kilat = false)
    {
        try {
            return TransaksiYspp::jalankan($this->obj_db, function () use ($int_loan_id, $kilat) {
                return $this->catatKembali((int)$int_loan_id, $kilat);
            });
        } catch (Throwable $e) {
            $this->error = 'Status belum terkonfirmasi. Periksa pinjaman dan riwayat sebelum memproses lagi.';
            return false;
        }
    }

    private function catatKembali(int $int_loan_id, bool $kilat)
    {
        $aktif = $this->obj_db->execute_query('SELECT item_code FROM loan
            WHERE loan_id=? AND member_id=? AND is_lent=1 AND is_return=0',
            [$int_loan_id, $this->member_id])->fetch_row();
        if (!$aktif) {
            $this->error = 'Pinjaman ini tidak aktif. Muat ulang daftar pinjaman anggota.';
            return false;
        }
        if ($this->obj_db->execute_query("SELECT 1 FROM fines WHERE member_id=? AND description LIKE ? LIMIT 1",
            [$this->member_id, 'YSPP | Menunggu | Buku | '.$int_loan_id.' | %'])->num_rows) {
            $this->error = 'Buku sedang ditandai hilang. Buka Denda dan barang. Terima pengganti atau batalkan tanda hilang jika buku sudah ditemukan.';
            return false;
        }
        $this->pinjamanLain = (bool)$this->obj_db->execute_query(
            'SELECT 1 FROM loan WHERE item_code=? AND loan_id<>? AND is_lent=1 AND is_return=0 LIMIT 1',
            [$aktif[0], $int_loan_id])->num_rows;
        if ($kilat && $this->pinjamanLain) {
            $this->error = 'Ada beberapa pinjaman aktif untuk kode ini. Tidak ada data yang diubah. Periksa Pinjaman Saat Ini pada akun anggota terkait.';
            return false;
        }
        $_return_date = date('Y-m-d');
        $_fines = $this->dendaKembali = self::countOverdueValue($int_loan_id, $_return_date);
        $this->obj_db->execute_query('UPDATE loan SET is_return=1, return_date=?, last_update=NOW()
            WHERE loan_id=? AND member_id=? AND is_lent=1 AND is_return=0',
            [$_return_date, $int_loan_id, $this->member_id]);
        if ($this->obj_db->affected_rows !== 1) {
            $this->error = 'Pinjaman sudah diproses. Periksa daftar pinjaman anggota.';
            return false;
        }
        $this->updateLoanHistory($int_loan_id, ['is_return'=>1, 'return_date'=>$_return_date]);
        $this->catatTerlambat($_fines, $_return_date);

        // add to receipt
        if (isset($_SESSION['receipt_record'])) {
            // get item data
            $_title_q = $this->obj_db->query('SELECT b.title, b.classification, l.* FROM loan AS l
                LEFT JOIN item AS i ON l.item_code=i.item_code
                INNER JOIN biblio AS b ON i.biblio_id=b.biblio_id WHERE l.loan_id='.$int_loan_id);
            $_title_d = $_title_q->fetch_assoc();
            $_returns = array();
            $_returns = $_title_d;
            $_returns['overdues'] = $_fines;
            $_returns['itemCode'] = $_title_d['item_code'];
            $_returns['returnDate'] = $_return_date;
            $_SESSION['receipt_record']['return'][] = $_returns;
        }
        // check if this item is being reserved by other member
        $_resv_q = $this->obj_db->query("SELECT l.item_code FROM reserve AS rs
            INNER JOIN loan AS l ON rs.item_code=l.item_code
            WHERE l.loan_id=$int_loan_id AND rs.member_id!='".$this->member_id."'");
        if ($_resv_q->num_rows > 0) {
            return ITEM_RESERVED;
        }
        return true;
    }



    private function catatTerlambat($denda, string $hari): void
    {
        if (!$denda || !is_numeric($denda['days']) || $denda['days']<=0) return;
        $this->loan_have_overdue = true;
        $this->overdue_days = $denda['days'];
        if ($denda['value'] > 0) {
            $uraian = str_replace('{item_code}', $denda['item'], __('Overdue fines for item {item_code}'));
            $this->obj_db->execute_query('INSERT INTO fines (fines_date,member_id,debet,credit,description)
                VALUES(?,?,?,0,?)', [$hari, $this->member_id, $denda['value'], $uraian]);
        }
        if (isset($_SESSION['receipt_record'])) {
            $_SESSION['receipt_record']['fines'][] = ['days'=>$denda['days'],'value'=>$denda['value']];
        }
    }

    public function extendItemLoan($int_loan_id)
    {
        try {
            return TransaksiYspp::jalankan($this->obj_db, fn() => $this->perpanjang((int)$int_loan_id));
        } catch (Throwable $e) {
            $this->error = 'Periksa tanggal jatuh tempo terbaru sebelum mengulang perpanjangan.';
            return false;
        }
    }

    private function perpanjang(int $int_loan_id)
    {
        $data = $this->obj_db->execute_query("SELECT l.item_code,l.renewed,l.due_date,lr.loan_periode,lr.reborrow_limit,
            s.no_loan,c.coll_type_name FROM loan l JOIN item i ON l.item_code=i.item_code
            LEFT JOIN mst_loan_rules lr ON l.loan_rules_id=lr.loan_rules_id
            LEFT JOIN mst_item_status s ON i.item_status_id=s.item_status_id
            LEFT JOIN mst_coll_type c ON i.coll_type_id=c.coll_type_id
            WHERE l.loan_id=? AND l.member_id=? AND l.is_lent=1 AND l.is_return=0",
            [$int_loan_id,$this->member_id])->fetch_assoc();
        if (!$data || $this->is_pending || $this->is_expire || $data['no_loan'] ||
            in_array(strtolower(trim((string)$data['coll_type_name'])),['reference','referensi'],true) ||
            (int)$data['renewed'] >= (int)($data['reborrow_limit'] ?? $this->reborrow_limit) ||
            in_array($int_loan_id, $_SESSION['reborrowed'] ?? [])) {
            $this->error = 'Perpanjangan ditolak. Periksa status, masa aktif dan batas perpanjangan.';
            return false;
        }
        if ($this->obj_db->execute_query('SELECT 1 FROM reserve WHERE item_code=? AND member_id<>? LIMIT 1',
            [$data['item_code'],$this->member_id])->num_rows) return ITEM_RESERVED;
        $this->loan_periode = $data['loan_periode'] ?? $this->loan_periode;
        // due date
        $_loan_date = date('Y-m-d');
        // calculate due date
        $_due_date = simbio_date::getNextDate($this->loan_periode, max($_loan_date,$data['due_date']));
        $_due_date = simbio_date::getNextDateNotHoliday($_due_date, $this->holiday_dayname, $this->holiday_date);
        // check if due date is not more than member expiry date
        $_expiry_date_compare = simbio_date::compareDates($_due_date, $this->expire_date);
        if ($_expiry_date_compare != $this->expire_date) {
            $_due_date = $this->expire_date;
        }
        if ($_due_date <= $data['due_date']) {
            $this->error='Masa aktif anggota tidak cukup untuk perpanjangan.';
            return false;
        }
        $fines = $this->dendaKembali = self::countOverdueValue($int_loan_id, $_loan_date);
        $this->obj_db->execute_query('UPDATE loan SET renewed=renewed+1,due_date=?,return_date=NULL,last_update=NOW()
            WHERE loan_id=? AND member_id=? AND is_lent=1 AND is_return=0 AND renewed=?',
            [$_due_date,$int_loan_id,$this->member_id,$data['renewed']]);
        if ($this->obj_db->affected_rows !== 1) {
            $this->error = 'Pinjaman berubah. Muat ulang daftar pinjaman.';
            return false;
        }
        $this->obj_db->execute_query('UPDATE loan_history SET due_date=?,renewed=?,is_return=0,return_date=NULL,last_update=NOW()
            WHERE loan_id=?', [$_due_date,(int)$data['renewed']+1,$int_loan_id]);
        $this->catatTerlambat($fines, $_loan_date);
        $_SESSION['reborrowed'][] = $int_loan_id;
        // add to receipt
        if (isset($_SESSION['receipt_record'])) {
            // get item data
            $_title_q = $this->obj_db->query('SELECT b.title, b.classification, l.* FROM loan AS l
                LEFT JOIN item AS i ON l.item_code=i.item_code
                INNER JOIN biblio AS b ON i.biblio_id=b.biblio_id WHERE l.loan_id='.$int_loan_id);
            $_title_d = $_title_q->fetch_assoc();
            $_loans = array();
            $_loans = $_title_d;
            $_loans['itemCode'] = $_title_d['item_code'];
            $_loans['loanDate'] = $_loan_date;
            $_loans['dueDate'] = $_due_date;
            $_SESSION['receipt_record']['extend'][] = $_loans;
        }
        return true;
    }


    /**
     * count overdue value
     * @param   integer $int_loan_id
     * @param   string  $str_return_date
     * @return  boolean|string|integer
     **/
    public function countOverdueValue($int_loan_id, $str_return_date)
    {
        $_on_grace_periode = false;
        // get due date for this loan
        $_loan_q = $this->obj_db->query("SELECT l.due_date, l.loan_rules_id, l.item_code FROM loan AS l WHERE loan_id=$int_loan_id");
        $_loan_d = $_loan_q->fetch_row();
        // compare dates
        $_date = simbio_date::compareDates($str_return_date, $_loan_d[0]);
        if ($_date == $str_return_date) {
            // how many days the overdue
            $_overdue_days = simbio_date::calcDay($str_return_date, $_loan_d[0]);

            /* modified by Indra Sutriadi */
            if ($this->ignore_holidays_fine_calc === true || $this->ignore_holidays_fine_calc > 0) {
                // count holiday and subtract it from overdue days
                $_holiday_count = simbio_date::countHolidayBetween($_loan_d[0], $str_return_date, $this->holiday_dayname, $this->holiday_date);
                $_overdue_days_ignore_holiday = $_overdue_days-$_holiday_count;
                // prevent negative value, if $_holiday_count > $_overdue_days
                if ($_overdue_days_ignore_holiday < 0) return false;
            }
            /* end of modification */

            if ($_overdue_days < 1) {
                return false;
            }
            // check for grace periode
            if (!empty($this->grace_periode)) {
                $_due_plus_grace_date = simbio_date::getNextDate($this->grace_periode, $_loan_d[0]);
                $_latest_date = simbio_date::compareDates($str_return_date, $_due_plus_grace_date);
                if ($_latest_date == $_due_plus_grace_date) {
                    $_on_grace_periode = true;
                }
            }
            // check for loan rules if any
            if (!empty($_loan_d[1])) {
                $_loan_rules_q = $this->obj_db->query('SELECT fine_each_day, grace_periode FROM mst_loan_rules WHERE loan_rules_id='.$_loan_d[1]);
                $_loan_rules_d = $_loan_rules_q->fetch_row();
                $this->fine_each_day = $_loan_rules_d[0];
                // check for grace periode
                if (!empty($_loan_rules_d[1])) {
                    $_due_plus_grace_date = simbio_date::getNextDate($_loan_rules_d[1], $_loan_d[0]);
                    $_latest_date = simbio_date::compareDates($str_return_date, $_due_plus_grace_date);
                    if ($_latest_date == $_due_plus_grace_date) {
                        $_on_grace_periode = true;
                    }
                }
            }
            // calculate fines value
            if ($_on_grace_periode) {
                return array('days' => 'Masa tenggang', 'value' => 0, 'item' => $_loan_d[2]);
            } else {
                $_fines_value = $this->fine_each_day*$_overdue_days;
                if (isset($_overdue_days_ignore_holiday)){
                    $_fines_value = $this->fine_each_day*$_overdue_days_ignore_holiday;
                    $_overdue_days = $_overdue_days_ignore_holiday;
                }
                return array('days' => $_overdue_days, 'value' => $_fines_value, 'item' => $_loan_d[2]);
            }
        }
        return false;
    }


    /**
     * Get overdue days
     * @return  integer
     **/
    public function getOverdueDays()
    {
        return $this->overdue_days;
    }


    /**
     * Convert literal values from simbio_dbop to actual values
     * @param   mixed $value
     * @return  mixed
     **/
    protected function convertLiteralValue($value)
    {
        if (is_string($value) && strpos($value, 'literal{') === 0) {
            // Extract value from literal{value} format
            return intval(str_replace(['literal{', '}'], '', $value));
        }
        return $value;
    }


    /**
     * Insert loan history record (replaces insert_loan_history trigger)
     * @param   integer $loan_id
     * @param   array   $loan_data
     * @return  boolean
     **/
    protected function insertLoanHistory($loan_id, $loan_data)
    {
        // Muat nilai asli, termasuk ID dengan nol di depan, dari pinjaman yang baru dibuat.
        $this->obj_db->execute_query("INSERT INTO loan_history
            (loan_id,item_code,biblio_id,title,call_number,classification,gmd_name,language_name,location_name,
             collection_type_name,member_id,member_name,member_type_name,loan_date,due_date,renewed,is_lent,
             is_return,return_date,input_date,last_update)
            SELECT l.loan_id,l.item_code,b.biblio_id,LEFT(b.title,300),COALESCE(i.call_number,b.call_number),
                   b.classification,g.gmd_name,lang.language_name,ml.location_name,ct.coll_type_name,
                   l.member_id,m.member_name,t.member_type_name,l.loan_date,l.due_date,l.renewed,
                   l.is_lent,l.is_return,l.return_date,l.input_date,l.last_update
            FROM loan l JOIN item i ON i.item_code=l.item_code
            JOIN biblio b ON i.biblio_id=b.biblio_id
            JOIN member m ON m.member_id=l.member_id
            LEFT JOIN mst_gmd g ON g.gmd_id=b.gmd_id
            LEFT JOIN mst_language lang ON b.language_id=lang.language_id
            LEFT JOIN mst_location ml ON i.location_id=ml.location_id
            LEFT JOIN mst_coll_type ct ON i.coll_type_id=ct.coll_type_id
            LEFT JOIN mst_member_type t ON t.member_type_id=m.member_type_id
            WHERE l.loan_id=? AND l.member_id=? AND l.item_code=?", [$loan_id,$loan_data['member_id'],$loan_data['item_code']]);
        return $this->obj_db->affected_rows === 1;
    }

    /**
     * Update loan history record (replaces update_loan_history trigger)
     * @param   integer $loan_id
     * @param   array   $updated_data
     * @return  boolean
     **/
    protected function updateLoanHistory($loan_id, $updated_data)
    {
        $set = [];
        $args = [];
        foreach (['is_lent','is_return','renewed','return_date','due_date'] as $field) {
            if (array_key_exists($field, $updated_data)) {
                $set[] = $field.'=?';
                $args[] = $updated_data[$field]==='NULL' ? null : $updated_data[$field];
            }
        }
        if (!$set) return false;
        $args[] = (int)$loan_id;
        return $this->obj_db->execute_query('UPDATE loan_history SET '.implode(', ', $set).', last_update=NOW() WHERE loan_id=?', $args);
    }

    /**
     * Delete loan history record (replaces delete_loan_history trigger)
     * @param   integer $loan_id
     * @return  boolean
     **/
    protected function deleteLoanHistory($loan_id)
    {
        $delete_query = "DELETE FROM loan_history WHERE loan_id=$loan_id";
        $delete_result = $this->obj_db->query($delete_query);
        return $delete_result !== false;
    }


    /**
     * Finish loan transaction session
     * @return  void
     **/
    public function finishLoanSession()
    {
        try {
            return TransaksiYspp::jalankan($this->obj_db, function () {
                $masalah = TransaksiYspp::periksa($this->obj_db, (string)$this->member_id);
                if ($masalah !== null) {
                    $this->error = 'Pinjaman baru belum disimpan. '.$masalah;
                    return TRANS_FLUSH_ERROR;
                }
                return $this->simpanAntrean();
            });
        } catch (Throwable $e) {
            $this->error = 'Simpan belum terkonfirmasi. Periksa daftar pinjaman sebelum mengulang.';
            return TRANS_FLUSH_ERROR;
        }
    }

    private function simpanAntrean()
    {
        // receipt
        if (isset($_SESSION['receipt_record'])) {
            if (isset($_SESSION['receipt_record']['return']) || isset($_SESSION['receipt_record']['extend']) || isset($_SESSION['temp_loan'])) {
                $_SESSION['receipt_record']['memberID'] = $this->member_id;
                $_SESSION['receipt_record']['memberName'] = $this->member_name;
                $_SESSION['receipt_record']['memberType'] = $this->member_type_name;
                $_SESSION['receipt_record']['date'] = date('Y-m-d H:i:s');
            } else {
                unset($_SESSION['receipt_record']);
            }
        }
        // count number of loans
        if (count($_SESSION['temp_loan']) > 0) {
            foreach ($_SESSION['temp_loan'] as $loan_item) {
                // insert loan data to database
                if ($loan_item['loan_rules_id']) {
                    $data['loan_rules_id'] = $loan_item['loan_rules_id'];
                } else {
                    $data['loan_rules_id'] = 'literal{0}';
                }
                $data['item_code'] = $loan_item['item_code'];
                $data['member_id'] = $this->member_id;
                $data['loan_date'] = $loan_item['loan_date'];
                $data['due_date'] = $loan_item['due_date'];
                $data['renewed'] = 'literal{0}';
                $data['is_lent'] = 1;
                $data['is_return'] = 'literal{0}';
                $data['input_date'] = date("Y-m-d H:i:s");
                $data['last_update'] = date("Y-m-d H:i:s");
                $data['uid'] = $_SESSION['uid'];
                try {
                    $saved = $this->obj_db->execute_query(
                        'INSERT INTO loan (loan_rules_id,item_code,member_id,loan_date,due_date,renewed,is_lent,is_return,input_date,last_update,uid)
                         VALUES (?,?,?,?,?,0,1,0,?,?,?)',
                        [(int)$loan_item['loan_rules_id'], $data['item_code'], $data['member_id'], $data['loan_date'],
                         $data['due_date'], $data['input_date'], $data['last_update'], $data['uid']]);
                    if ($saved) {
                        unset($_SESSION['temp_loan'][$loan_item['item_code']]);
                        # get last insert id (loan_id)
                        $loan_id = $this->obj_db->insert_id;

                        // Insert loan history (replaces insert_loan_history trigger)
                        try {
                            if (!$this->insertLoanHistory($loan_id, $data)) {
                                throw new RuntimeException('Riwayat pinjaman belum tercatat.');
                            }
                        } catch (Throwable $e) {
                            // Pada MyISAM, batalkan hanya baris baru yang gagal dicatat ke riwayat.
                            $this->obj_db->execute_query('DELETE FROM loan WHERE loan_id=? AND item_code=? AND member_id=? AND is_return=0',
                                [$loan_id,$data['item_code'],$this->member_id]);
                            $_SESSION['temp_loan'][$loan_item['item_code']] = $loan_item;
                            throw $e;
                        }

                        if (isset($_SESSION['receipt_record'])) {
                            // get title
                            $_title_q = $this->obj_db->execute_query(
                                'SELECT title, classification FROM biblio b JOIN item i ON b.biblio_id=i.biblio_id WHERE i.item_code=?',
                                [$data['item_code']]);
                            $_title_d = $_title_q->fetch_row();
                            $_title = $_title_d[0];
                            $_classification = $_title_d[1];
                            // add to receipt
                            $data_loan = (array)circapi::loan_load_by_id($this->obj_db, $loan_id);
                            $_loans = array ();
                            $_loans = $data_loan;
                            $_loans['itemCode'] = $data['item_code'];
                            $_loans['title'] = $_title;
                            $_loans['classification'] = $_classification;
                            $_loans['loanDate'] = $data['loan_date'];
                            $_loans['dueDate'] = $data['due_date'];
                            $_SESSION['receipt_record']['loan'][] = $_loans;
                        }
                        $this->obj_db->execute_query('DELETE FROM reserve WHERE member_id=? AND item_code=?',
                            [$this->member_id, $data['item_code']]);
                    } else {
                        throw new RuntimeException('Penyimpanan gagal');
                    }
                } catch (Throwable $e) {
                    $this->error = 'Sebagian data mungkin sudah tersimpan. Muat ulang Sirkulasi dan cocokkan pinjaman sebelum melanjutkan.';
                    return TRANS_FLUSH_ERROR;
                }
            }
            // clean all circulation sessions
            $_SESSION['temp_loan'] = array();
            $_SESSION['reborrowed'] = array();
            unset($_SESSION['memberID']);
            return TRANS_FLUSH_SUCCESS;
        } else {
            // clean all circulation sessions
            $_SESSION['temp_loan'] = array();
            $_SESSION['reborrowed'] = array();
            unset($_SESSION['memberID']);
        }
    }
}