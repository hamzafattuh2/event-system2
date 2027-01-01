import {spawn,execFileSync} from 'node:child_process'
import {mkdtempSync,writeFileSync,rmSync} from 'node:fs'
import {tmpdir} from 'node:os'
import {join} from 'node:path'
import assert from 'node:assert/strict'

const dir = mkdtempSync(join(tmpdir(),'booking-'))
const db = join(dir,'race.sqlite')
writeFileSync(db,'')
const env = {...process.env, APP_ENV:'testing', DB_CONNECTION:'sqlite', DB_DATABASE:db,
    DB_URL:'', CACHE_STORE:'array', SESSION_DRIVER:'array', BCRYPT_ROUNDS:'4',
    MOCK_PAYMENT_DECLINE:'false', LOG_CHANNEL:'null', APP_CONFIG_CACHE:join(dir,'config.php')}
const run = mode => JSON.parse(execFileSync('php',['tests/race.php',mode],{env}))
const workers = []
try {
    const tokens = run('setup')
    const ready = tokens.map(() => new Promise((resolve,reject)=>{
        const child = spawn('php',['tests/race.php','worker'],{env,stdio:['pipe','pipe','inherit']})
        workers.push(child)
        child.once('error',reject)
        child.once('exit',()=>reject(Error('Worker exited before barrier')))
        child.stdout.once('data',data=>String(data).trim()==='ready'?resolve():reject(Error(String(data))))
    }))
    await Promise.all(ready)
    const results = workers.map((child,i)=>new Promise(resolve=>{
        let result = ''
        child.stdout.on('data',chunk=>result+=chunk)
        child.once('close',()=>resolve(Number(result)))
        child.stdin.end(tokens[i]+'\n')
    }))
    const codes = await Promise.all(results)
    console.log(Object.groupBy(codes,Number),run('check'))
    assert.equal(codes.filter(c=>c===201).length,10)
    assert.equal(codes.filter(c=>c===409).length,40)
    assert.deepEqual(run('check'),[10,10,10,10])
} finally {
    workers.forEach(child=>{if(child.exitCode===null) child.kill()})
    rmSync(dir,{recursive:true,force:true,maxRetries:5})
}