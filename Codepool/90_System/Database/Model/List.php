<?php

/*
 * To change this template, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of List
 *
 * @author mba
 */
class ML_Database_Model_List {
    /**
     *
     * @var ML_Database_Model_Table_Abstract $oModel
     */
    protected $oModel=null;
    /**
     * @var ML_Database_Model_Query_Select $oSelection
     */
    protected $oSelection=null;
    protected $aList=array();
    protected $iCountTotal=0;
    protected $sOrder='';
    public function __construct(){
        $this->init();
    }
    public function init(){
        $this->reset();
        $this->oSelection = MLDatabase::factorySelectClass();
        return $this;
    }
    public function setModel(ML_Database_Model_Table_Abstract $oModel){
        $this->init();
        $this->oModel=$oModel;
        $this->oSelection
            ->init()
            ->select('*')
            ->from($this->oModel->getTableName())
        ;
        $aData=$this->oModel->data(false);
//        $aCols=$oModel->getTableInfo();
//        array_change_key_case($aCols);
//        foreach(array_keys($aData) as $sData ){
//            if(!array_key_exists(strtolower($sData),$aCols)){
//                unset($aData[$sData]);
//            }
//        }
        if(count($aData)>0){
            $this->oSelection->where($aData);
        }
        $iFrom = $this->oModel->getFrom();
        $iLimit = $this->oModel->getLimit();
        $this->oSelection->limit($iFrom, $iLimit);
        if($this->sOrder!=''){
            $this->oSelection->orderBy($this->sOrder);
        }
        return $this;
    }
    public function getModel(){
        return $this->oModel;
    }
    /**
     * 
     * @return ML_Database_Model_Query_Select
     */
    public function getQueryObject(){
        return $this->oSelection;
    }
    public function reset(){
        if($this->oSelection!==null){
            $this->oSelection->reset();
        }
        $this->aList=array();
        $this->iCountTotal=0;
        return $this;
    }
    public function setOrder($sOrder){
        $this->sOrder=$sOrder;
        return $this;
    }
    /**
     * builds and executes query(s)
     * @uses Reflection
     * @return \ML_Database_Model_List
     */
    protected function execute(){
        if(count($this->aList)==0){
            // TICKET #610757 — don't eagerly count(*) here; the only caller for that
            // value is getCountTotal() and most call paths never read it.
            $aResult = $this->oSelection->getResult();
            $this->iCountTotal = null;
            foreach ($aResult as $aRow) {
                $this->addLoadedRow($aRow);
            }
            // No pagination on this query -> we already know the total from the result set.
            if (!$this->oSelection->hasLimit()) {
                $this->iCountTotal = count($aResult);
            }
        }
        return $this;
    }

    /**
     * @return array
     */
    public function getList(){
        return $this->execute()->aList;
    }

    public function getByKey($sKey){
        $this->execute();
        if(isset($this->aList[$sKey])){
            return $this->aList[$sKey];
        }else{
            throw new Exception('`'.$sKey.'` not exist.');
        }
    }
    public function getCountTotal(){
        $this->execute();
        // TICKET #610757 — getCount() is only run on demand here; execute() no longer issues it.
        if ($this->iCountTotal === null) {
            $this->iCountTotal = $this->oSelection->getCount(true);
        }
        return (int)$this->iCountTotal;
    }
    public function get($sName, $blDistinct=false){
        $aOut=array();
        $aData=array();
        foreach($this->getList() as $oTable){
            $aData[$this->calcListKey($oTable)]=$oTable->get($sName);
        }
        if($blDistinct){
            $aCompare= array();
            foreach($aData as $sKey=>$mValue){
                $sSerialized=  serialize($mValue);
                if(!in_array($sSerialized, $aCompare)){
                    $aOut[$sKey]=$mValue;
                    $aCompare[]=$sSerialized;
                }
            }
        }else{
            $aOut=$aData;
        }
        return $aOut;
    }
    public function delete(){
        foreach($this->getList() as $oTable){
            $oTable->delete();
        }
        $this->reset();
        return $this;
    }
    /**
     * Add a brand-new row to the list (not known to exist in the database).
     *
     * The model is left "unloaded" (blLoaded stays null) so that a later
     * save() performs the correct INSERT-vs-UPDATE decision based on the row's
     * real existence. Used by callers that build a new entry from request data,
     * e.g. preparing a not-yet-prepared product.
     *
     * For rows that were just returned by this list's own SELECT query, use
     * addLoadedRow() instead — that path keeps the #610757 OOM optimization.
     *
     * @param array $aArray
     * @return $this
     */
    public function add($aArray){
        $sClass = get_class($this->oModel);
        $oTable = new $sClass;
        $aData=array_merge($this->oModel->data(false),$aArray);
        foreach($aData as $sKey=>$sValue){
            $oTable->set($sKey,$sValue);
        }
        $this->aList[$this->calcListKey($oTable)]=$oTable;
        return $this;
    }

    /**
     * Add a row that was just returned by this list's SELECT query.
     *
     * TICKET #610757 — mark the table model as loaded so a later get() on a
     * null-valued column does not trigger an unnecessary per-row SELECT * via
     * Table_Abstract::load(). MUST NOT be used for rows that do not yet exist in
     * the database, otherwise save() would issue an UPDATE matching zero rows
     * instead of an INSERT (see add()).
     *
     * @param array $aArray row keyed by column name as returned by the DB driver
     * @return $this
     */
    protected function addLoadedRow($aArray){
        $sClass = get_class($this->oModel);
        $oTable = new $sClass;
        $aData=array_merge($this->oModel->data(false),$aArray);
        $oTable->markLoadedFromRow($aData);
        // Trigger subclass load() so post-load side effects still run (e.g.
        // Amazon/Ebay/Temu Prepare's loadLongTextFields()). Table_Abstract::load()
        // itself short-circuits because blLoaded is now true, so no extra SELECT.
        $oTable->load();
        $this->aList[$this->calcListKey($oTable)]=$oTable;
        return $this;
    }
    public function save(){
        foreach($this->getList() as $oTable){
            /** @var $oTable ML_Database_Model_Table_Abstract */
            $oTable->save();
        }
        return $this;
    }
    public function data(){
        $aData=array();
        foreach($this->getList() as $oTable){
            $aData[$this->calcListKey($oTable)]=$oTable->data();
        }
        return $aData;
    }
    public function set($sKey, $mValue){
        foreach($this->getList() as $oTable){
            $oTable->set($sKey, $mValue);
        }
        return $this;
    }

    /**
     * @todo here we should "new $this->oModel" instead of "$this->oModel", if key of existing object was filled, getMissingKeys will return empty array, but it is global, it should be tested carefully
     * @param $oTable
     * @return string
     */
    protected function calcListKey($oTable){
        $aKeys=$this->oModel->getMissingKeys();
        $sVector='';
        foreach($aKeys as $sKey){
            $mValue=$oTable->get($sKey);
            // get() auto-decodes JSON key fields (e.g. magnalister_apirequests.data)
            // to an array/object. Concatenating that directly triggers a PHP
            // "Array to string conversion" warning, which Shopware's strict error
            // handler turns into a fatal ErrorException. Serialize non-scalars so
            // the key stays a stable string. Scalars keep their previous value.
            if(!is_scalar($mValue) && $mValue!==null){
                $mValue=json_encode($mValue);
            }
            $sVector.='['.$mValue.']';
        }
        return $sVector;
    }
}