-- Integritetsregler for MySQL/MariaDB (svarer til triggerne i migrations/sqlite/001_skema.sql).
-- Sætningerne adskilles af linjer med $$, fordi triggere indeholder semikolon.

CREATE TRIGGER trg_log_no_update BEFORE UPDATE ON aendringslog FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ændringsloggen kan ikke ændres'
$$
CREATE TRIGGER trg_log_no_delete BEFORE DELETE ON aendringslog FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ændringsloggen kan ikke slettes'
$$
CREATE TRIGGER trg_post_update BEFORE UPDATE ON posteringer FOR EACH ROW
BEGIN
  IF OLD.status = 'bogfoert' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bogført postering kan ikke ændres – brug rettelsespostering';
  END IF;
  IF OLD.status = 'kladde' AND NEW.status = 'bogfoert' THEN
    IF (SELECT COALESCE(SUM(debet_oere),0) - COALESCE(SUM(kredit_oere),0) FROM posteringslinjer WHERE postering_id = NEW.id) <> 0 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Debet og kredit balancerer ikke';
    END IF;
    IF (SELECT COUNT(*) FROM posteringslinjer WHERE postering_id = NEW.id) < 2 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'En postering skal have mindst to linjer';
    END IF;
    IF NEW.bilagsnummer IS NULL THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bilagsnummer mangler';
    END IF;
    IF (SELECT laast FROM regnskabsaar WHERE id = NEW.regnskabsaar_id) = 1 THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Regnskabsåret er låst';
    END IF;
  END IF;
END
$$
CREATE TRIGGER trg_post_no_delete_booked BEFORE DELETE ON posteringer FOR EACH ROW
BEGIN
  IF OLD.status = 'bogfoert' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bogført postering kan ikke slettes';
  END IF;
END
$$
CREATE TRIGGER trg_post_locked_year BEFORE INSERT ON posteringer FOR EACH ROW
BEGIN
  IF (SELECT laast FROM regnskabsaar WHERE id = NEW.regnskabsaar_id) = 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Regnskabsåret er låst';
  END IF;
END
$$
CREATE TRIGGER trg_linje_ins_booked BEFORE INSERT ON posteringslinjer FOR EACH ROW
BEGIN
  IF (SELECT status FROM posteringer WHERE id = NEW.postering_id) = 'bogfoert' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Linjer på bogført postering kan ikke tilføjes';
  END IF;
END
$$
CREATE TRIGGER trg_linje_upd_booked BEFORE UPDATE ON posteringslinjer FOR EACH ROW
BEGIN
  IF (SELECT status FROM posteringer WHERE id = OLD.postering_id) = 'bogfoert' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Linjer på bogført postering kan ikke ændres';
  END IF;
END
$$
CREATE TRIGGER trg_linje_del_booked BEFORE DELETE ON posteringslinjer FOR EACH ROW
BEGIN
  IF (SELECT status FROM posteringer WHERE id = OLD.postering_id) = 'bogfoert' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Linjer på bogført postering kan ikke slettes';
  END IF;
END
$$
CREATE TRIGGER trg_konto_no_delete BEFORE DELETE ON konti FOR EACH ROW
BEGIN
  IF EXISTS (SELECT 1 FROM posteringslinjer WHERE konto_id = OLD.id) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Konto med posteringer kan ikke slettes – deaktivér den';
  END IF;
END
$$
CREATE TRIGGER trg_bilag_no_delete BEFORE DELETE ON bilag FOR EACH ROW
BEGIN
  IF OLD.status = 'bogfoert' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bogført bilag kan ikke slettes';
  END IF;
END
$$
CREATE TRIGGER trg_bilagsrel_no_delete BEFORE DELETE ON bilagsrelationer FOR EACH ROW
BEGIN
  IF (SELECT status FROM posteringer WHERE id = OLD.postering_id) = 'bogfoert' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Bilagsrelation på bogført postering kan ikke slettes';
  END IF;
END
$$
CREATE TRIGGER trg_godk_no_update BEFORE UPDATE ON revisionsgodkendelser FOR EACH ROW
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Registreret revisorvurdering kan ikke ændres – registrér en ny'
$$
CREATE TRIGGER trg_paat_frigivet BEFORE UPDATE ON revisionspaategninger FOR EACH ROW
BEGIN
  IF OLD.status = 'frigivet' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Frigivet påtegning kan ikke ændres';
  END IF;
END
$$
