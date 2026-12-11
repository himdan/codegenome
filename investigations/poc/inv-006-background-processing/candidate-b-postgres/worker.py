import json, os, time, psycopg

dsn = os.environ['DATABASE_URL']
conn = psycopg.connect(dsn, autocommit=True)
processed = []
idle = 0
while True:
    with conn.cursor() as cur:
        cur.execute("""
            SELECT id, payload, attempts FROM jobs
            WHERE status='pending' AND available_at <= now()
            ORDER BY id
            FOR UPDATE SKIP LOCKED
            LIMIT 1
        """)
        row = cur.fetchone()
        if row is None:
            idle += 1
            if idle >= 2:
                break
            time.sleep(1)
            continue
        idle = 0
        job_id, payload, attempts = row
        job = payload if isinstance(payload, dict) else json.loads(payload)
        if job.get('fail_once') and attempts == 0:
            cur.execute("UPDATE jobs SET status='deadletter', attempts=attempts+1, last_error='simulated failure' WHERE id=%s", (job_id,))
            print(json.dumps({'event':'deadletter','id':job['id']}, sort_keys=True), flush=True)
            continue
        cur.execute("UPDATE jobs SET status='done', attempts=attempts+1, processed_at=now() WHERE id=%s", (job_id,))
        processed.append(job['id'])
        print(json.dumps({'event':'processed','id':job['id']}, sort_keys=True), flush=True)
print(json.dumps({'event':'worker_exit','processed':processed}, sort_keys=True), flush=True)
