# Kør: python3 tests/test_schema.py  – tester databasens integritetsregler (SQLite)
import sqlite3,sys
db=sqlite3.connect(':memory:'); db.execute('PRAGMA foreign_keys=ON')
db.executescript((__import__('pathlib').Path(__file__).resolve().parent.parent/'migrations'/'sqlite'/'001_skema.sql').read_text(encoding='utf-8'))
x=db.execute
x("insert into brugere(id,email,navn,status,oprettet_tid) values('u1','k@x.dk','Kasserer','aktiv','t')")
x("insert into regnskabsaar(id,navn,startdato,slutdato) values('a26','2026','2026-01-01','2026-12-31')")
def post(pid,lines,nr):
    x("insert into posteringer(id,regnskabsaar_id,dato,beskrivelse,type,oprettet_tid,oprettet_af,bilagsnummer) values(?,?,?,?,?,?,?,?)",(pid,'a26','2026-03-01','t','udgift','t','u1',nr))
    for i,(k,d,c) in enumerate(lines):
        x("insert into posteringslinjer(id,postering_id,konto_id,debet_oere,kredit_oere) values(?,?,?,?,?)",(pid+str(i),pid,k,d,c))
res=[]
post('p1',[('k4100',200000,0),('k5000',0,200000)],1)
x("update posteringer set status='bogfoert' where id='p1'"); res.append(('balanceret bogføres',True))
post('p2',[('k4100',200000,0),('k5000',0,199999)],2)
def expect_fail(name,sql,args=()):
    try: x(sql,args); res.append((name,False))
    except sqlite3.DatabaseError as e: res.append((name+' -> '+str(e),True))
expect_fail('ubalanceret afvises',"update posteringer set status='bogfoert' where id='p2'")
expect_fail('ret bogført afvises',"update posteringer set beskrivelse='x' where id='p1'")
expect_fail('slet bogført afvises',"delete from posteringer where id='p1'")
expect_fail('ret linje afvises',"update posteringslinjer set debet_oere=1 where id='p10'")
expect_fail('linje med både debet og kredit afvises',"insert into posteringslinjer(id,postering_id,konto_id,debet_oere,kredit_oere) values('z','p2','k4100',5,5)")
x("insert into aendringslog(tid,omraade,handling,objekttype,hash) values('t','regnskab','x','y','h')")
expect_fail('slet log afvises',"delete from aendringslog")
expect_fail('slet konto med posteringer afvises',"delete from konti where id='k4100'")
x("update regnskabsaar set laast=1 where id='a26'")
expect_fail('postering i låst år afvises',"insert into posteringer(id,regnskabsaar_id,dato,beskrivelse,type,oprettet_tid,oprettet_af) values('p3','a26','2026-01-01','t','udgift','t','u1')")
expect_fail('selvgodkendelse afvises',"insert into rolleanmodninger(id,type,bruger_id,rolle_kode,begrundelse,anmodet_af,anmodet_tid,behandlet_af,status) values('r1','tildel_rolle','u1','kasserer','x','u1','t','u1','godkendt')")
expect_fail('tildel sig selv rolle afvises',"insert into brugerroller(id,bruger_id,rolle_kode,gyldig_fra,tildelt_af) values('br','u1','kasserer','t','u1')")
ok=all(r[1] for r in res)
for r in res: print('OK ' if r[1] else 'FEJL',r[0])
print('tabeller:',db.execute("select count(*) from sqlite_master where type='table'").fetchone()[0])
sys.exit(0 if ok else 1)
