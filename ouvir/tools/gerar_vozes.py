import json,re,os,subprocess,sys,time,numpy as np,soundfile as sf
from kokoro_onnx import Kokoro
k=Kokoro('kokoro.onnx','voices.bin')
d=json.load(open('data.json'));S=[x for p in d['DATA'] for x in p[1]]
OUT='/home/claude/facul/ouvir/audio'
EN=['af_heart','af_bella','af_sarah','am_michael','am_fenrir','am_puck','bf_emma','bm_george']
PT=['pf_dora','pm_alex']
def fix(t):
    t=t.replace('Gilmário','Gilmario').replace(' IT,',' I.T.,').replace(' read ',' red ').replace('34','thirty-four').replace('GTech','G-Tech').replace(' — ',', ')
    return t
key=lambda w:re.sub(r"^'|'$",'',re.sub(r"[^a-z0-9']","",w.lower()))
words={}
for en,pt in S:
    for w in en.split():
        raw=re.sub(r"[^A-Za-zÀ-ÿ0-9']","",w); 
        if not raw: continue
        kk='i-t' if raw=='IT' else key(raw)
        sp={'gilmrio':'Gilmario','i-t':'I.T.','read':'red','34':'thirty-four','gtech':'G-Tech','i':'I'}.get(kk,raw)
        words[kk]=sp
def save(samples,sr,path):
    os.makedirs(os.path.dirname(path),exist_ok=True)
    # trim silence edges, keep 60 ms
    a=np.abs(samples);th=max(1e-4,a.max()*0.02);idx=np.where(a>th)[0]
    if len(idx): samples=samples[max(0,idx[0]-int(.06*sr)):min(len(samples),idx[-1]+int(.12*sr))]
    sf.write('/tmp/x.wav',samples,sr)
    subprocess.run(['ffmpeg','-v','error','-y','-i','/tmp/x.wav','-ac','1','-ar','24000','-b:a','48k',path],check=True)
    return round(len(samples)/sr,3)
man={'voices':EN,'pt':PT,'dur':{},'words':sorted(words)}
which=sys.argv[1]
t0=time.time()
if which=='sent':
    for v in EN:
        man['dur'][v]=[]
        for i,(en,pt) in enumerate(S):
            s,sr=k.create(fix(en),voice=v,speed=1.0,lang='en-gb' if v[0]=='b' else 'en-us')
            man['dur'][v].append(save(s,sr,f'{OUT}/{v}/s{i+1:02d}.mp3'))
        print(v,round(time.time()-t0),flush=True)
    for v in PT:
        man['dur'][v]=[]
        for i,(en,pt) in enumerate(S):
            s,sr=k.create(pt.replace(' — ',', '),voice=v,speed=1.0,lang='pt-br')
            man['dur'][v].append(save(s,sr,f'{OUT}/{v}/s{i+1:02d}.mp3'))
        print(v,round(time.time()-t0),flush=True)
    json.dump(man,open(f'{OUT}/manifest.json','w'))
else:
    for v in ['af_heart','am_michael','bf_emma','bm_george']:
        for kk,sp in words.items():
            s,sr=k.create(sp,voice=v,speed=0.95,lang='en-gb' if v[0]=='b' else 'en-us')
            save(s,sr,f'{OUT}/{v}/w/{kk}.mp3')
        print('words',v,round(time.time()-t0),flush=True)
