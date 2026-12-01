<?php
/* Copyright (C) 2010 Laurent Destailleur  <eldy@users.sourceforge.net>
 * Copyright (C) 2023 Alexandre Janniaux   <alexandre.janniaux@gmail.com>
 * Copyright (C) 2024       Frédéric France         <frederic.france@free.fr>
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
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 * or see https://www.gnu.org/
 */

/**
 *      \file       test/phpunit/ChargeSociales.php
 *		\ingroup    test
 *      \brief      PHPUnit test
 *		\remarks	To run this script as CLI:  phpunit filename.php
 */

global $conf,$user,$langs,$db,$mysoc;
//define('TEST_DB_FORCE_TYPE','mysql');	// This is to force using mysql driver
//require_once 'PHPUnit/Autoload.php';
require_once dirname(__FILE__).'/CommonClassTest.class.php';
require_once dirname(__FILE__).'/../../htdocs/compta/sociales/class/chargesociales.class.php';
require_once dirname(__FILE__).'/../../htdocs/compta/sociales/class/paymentsocialcontribution.class.php';
require_once dirname(__FILE__).'/../../htdocs/compta/bank/class/account.class.php';

if (empty($user->id)) {
	print "Load permissions for admin user nb 1\n";
	$user->fetch(1);
	$user->loadRights();
}
$conf->global->MAIN_DISABLE_ALL_MAILS = 1;


/**
 * Class for PHPUnit tests
 *
 * @backupGlobals disabled
 * @backupStaticAttributes enabled
 * @remarks	backupGlobals must be disabled to have db,conf,user and lang not erased.
 */
class ChargeSocialesTest extends CommonClassTest
{
	/**
	 * testChargeSocialesCreate
	 *
	 * @return	void
	 */
	public function testChargeSocialesCreate()
	{
		global $conf,$user,$langs,$db;
		$conf = $this->savconf;
		$user = $this->savuser;
		$langs = $this->savlangs;
		$db = $this->savdb;

		$localobject = new ChargeSociales($db);
		$localobject->initAsSpecimen();
		$result = $localobject->create($user, $langs, $conf);
		print __METHOD__." result=".$result."\n";

		$this->assertLessThan($result, 0);
		return $result;
	}

	/**
	 * testChargeSocialesFetch
	 *
	 * @param	int		$id		Id of social contribution
	 * @return	void
	 *
	 * @depends	testChargeSocialesCreate
	 * The depends says test is run only if previous is ok
	 */
	public function testChargeSocialesFetch($id)
	{
		global $conf,$user,$langs,$db;
		$conf = $this->savconf;
		$user = $this->savuser;
		$langs = $this->savlangs;
		$db = $this->savdb;

		$localobject = new ChargeSociales($db);
		$result = $localobject->fetch($id);
		print __METHOD__." id=".$id." result=".$result."\n";

		$this->assertLessThan($result, 0);
		return $localobject;
	}

	/**
	 * testChargeSocialesValid
	 *
	 * @param	ChargeSociales		$localobject	Social contribution
	 * @return	void
	 *
	 * @depends	testChargeSocialesFetch
	 * The depends says test is run only if previous is ok
	 */
	public function testChargeSocialesValid($localobject)
	{
		global $conf,$user,$langs,$db;
		$conf = $this->savconf;
		$user = $this->savuser;
		$langs = $this->savlangs;
		$db = $this->savdb;

		$result = $localobject->setPaid($user);
		print __METHOD__." id=".$localobject->id." result=".$result."\n";

		$this->assertLessThan($result, 0);
		return $localobject;
	}

	/**
	 * testChargeSocialesOther
	 *
	 * @param	ChargeSociales	$localobject		Social contribution
	 * @return	void
	 *
	 * @depends testChargeSocialesValid
	 * The depends says test is run only if previous is ok
	 */
	public function testChargeSocialesOther($localobject)
	{
		global $conf,$user,$langs,$db;
		$conf = $this->savconf;
		$user = $this->savuser;
		$langs = $this->savlangs;
		$db = $this->savdb;

		$result = $localobject->getNomUrl(1);
		print __METHOD__." id=".$localobject->id." result=".$result."\n";
		$this->assertNotEquals($result, '');

		$result = $localobject->getSommePaiement();
		print __METHOD__." id=".$localobject->id." result=".$result."\n";
		$this->assertLessThanOrEqual($result, 0);

		return $localobject->id;
	}

	/**
	 * testChargeSocialesDelete
	 *
	 * @param	int		$id			Social contribution
	 * @return 	void
	 *
	 * @depends	testChargeSocialesOther
	 * The depends says test is run only if previous is ok
	 */
	public function testChargeSocialesDelete($id)
	{
		global $conf,$user,$langs,$db;

		$conf = $this->savconf;
		$user = $this->savuser;
		$langs = $this->savlangs;
		$db = $this->savdb;

		$localobject = new ChargeSociales($db);
		$result = $localobject->fetch($id);
		$result = $localobject->delete($user);

		print __METHOD__." id=".$id." result=".$result."\n";
		$this->assertLessThan($result, 0);
		return $result;
	}

	/**
	 * testPaymentSocialContributionAddToBankCode
	 *
	 * The bank line must get the code of the payment mode, whether the payment gives its id (as posted by
	 * compta/paiement_charge.php) or its code, and Account::addline() must not warn about a numeric mode.
	 * A code that starts with a digit is a code, not an id.
	 *
	 * @return	void
	 */
	public function testPaymentSocialContributionAddToBankCode()
	{
		global $conf,$user,$langs,$db;
		$conf = $this->savconf;
		$user = $this->savuser;
		$langs = $this->savlangs;
		$db = $this->savdb;

		$account = new Account($db);
		$account->initAsSpecimen();
		$account->date_solde = dol_now();
		$accountid = $account->create($user);
		$this->assertGreaterThan(0, $accountid, 'Account::create failed: '.$account->error);

		$charge = new ChargeSociales($db);
		$charge->initAsSpecimen();
		$chargeid = $charge->create($user);
		$this->assertGreaterThan(0, $chargeid, 'ChargeSociales::create failed: '.$charge->error);

		$typepaymentid = dol_getIdFromCode($db, 'VIR', 'c_paiement', 'code', 'id', 1);
		$this->assertGreaterThan(0, $typepaymentid, 'VIR must be a known payment type in this environment');

		foreach (array($typepaymentid => 'VIR', 'VIR' => 'VIR', $typepaymentid.'X' => $typepaymentid.'X') as $paymentmode => $expectedcode) {
			$payment = new PaymentSocialContribution($db);
			$payment->chid = $chargeid;
			$payment->datepaye = dol_now();
			$payment->amounts = array($chargeid => 10);
			$payment->paiementtype = $paymentmode;
			$paymentid = $payment->create($user);
			$this->assertGreaterThan(0, $paymentid, 'PaymentSocialContribution::create failed: '.$payment->error);

			clearstatcache();
			$logsize = (int) filesize($this->logfile);
			$result = $payment->addPaymentToBank($user, 'payment_sc', '(SocialContributionPayment)', $accountid, '', '');
			$this->assertGreaterThan(0, $result, 'addPaymentToBank failed: '.$payment->error);
			$log = (string) file_get_contents($this->logfile, false, null, $logsize);
			$this->assertStringContainsString('PaymentSocialContribution::update_fk_bank', $log, 'The log must be written for this test to prove something');
			$this->assertStringNotContainsString('using numeric operations is deprecated', $log, 'Mode '.$paymentmode.' given as is to Account::addline()');

			$payment->fetch($paymentid);
			$bankline = new AccountLine($db);
			$this->assertGreaterThan(0, $bankline->fetch($payment->bank_line));
			$this->assertSame($expectedcode, $bankline->fk_type);

			$this->assertGreaterThan(0, $payment->delete($user));
		}

		$this->assertGreaterThan(0, $charge->delete($user));
		$this->assertGreaterThan(0, $account->delete($user));
	}
}
