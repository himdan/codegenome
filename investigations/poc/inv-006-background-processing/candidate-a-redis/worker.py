import os, json, time, redis

r = redis.Redis(host=os.environ.get('REDIS_HOST','redis'), port=6379, decode_responses=True)
processed = []
idle = 0
while True:
    item = r.brpop('jobs', timeout=2)
    if item is None:
        idle += 1
        if idle >= 2:
            break
        continue
    idle = 0
    _, payload = item
    job = json.loads(payload)
    if job.get('fail_once') and not r.get(f"failed:{job['id']}"):
        r.set(f"failed:{job['id']}", '1')
        r.rpush('jobs_deadletter', payload)
        print(json.dumps({'event':'deadletter','id':job['id']}, sort_keys=True), flush=True)
        continue
    job['status'] = 'processed'
    processed.append(job['id'])
    r.rpush('jobs_done', json.dumps(job, sort_keys=True))
    print(json.dumps({'event':'processed','id':job['id']}, sort_keys=True), flush=True)
print(json.dumps({'event':'worker_exit','processed':processed}, sort_keys=True), flush=True)
