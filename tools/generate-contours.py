# Membuat path SVG kontur topografi untuk resources/views/components/contours.blade.php.
# Pemakaian: python3 tools/generate-contours.py > paths.txt  (butuh numpy)
import numpy as np, sys
W,H=1200,720; nx,ny=241,145
xs=np.linspace(0,W,nx); ys=np.linspace(0,H,ny); X,Y=np.meshgrid(xs,ys)
def g(cx,cy,sx,sy,a): return a*np.exp(-(((X-cx)/sx)**2+((Y-cy)/sy)**2))
Z=(g(860,250,260,190,1.0)+g(1060,420,170,150,.55)+g(640,520,230,170,.45)+g(300,180,200,140,.35)
   +g(1150,120,140,120,.4)+0.04*np.sin(X/57+Y/91)+0.03*np.cos(X/83-Y/47))
levels=np.linspace(Z.min()+0.06,Z.max()-0.02,22)
def interp(p1,p2,v1,v2,l):
    t=(l-v1)/(v2-v1); return (p1[0]+t*(p2[0]-p1[0]), p1[1]+t*(p2[1]-p1[1]))
def march(l):
    segs=[]
    for j in range(ny-1):
        for i in range(nx-1):
            c=[(xs[i],ys[j]),(xs[i+1],ys[j]),(xs[i+1],ys[j+1]),(xs[i],ys[j+1])]
            v=[Z[j,i],Z[j,i+1],Z[j+1,i+1],Z[j+1,i]]
            idx=sum((1<<k) for k in range(4) if v[k]>l)
            if idx in (0,15): continue
            e=[]
            for k in range(4):
                a,b=k,(k+1)%4
                if (v[a]>l)!=(v[b]>l): e.append(interp(c[a],c[b],v[a],v[b],l))
            if len(e)==2: segs.append((e[0],e[1]))
            elif len(e)==4: segs.append((e[0],e[1])); segs.append((e[2],e[3]))
    return segs
def key(p): return (round(p[0],3),round(p[1],3))
def chain(segs):
    from collections import defaultdict
    adj=defaultdict(list)
    for s_i,(a,b) in enumerate(segs): adj[key(a)].append(s_i); adj[key(b)].append(s_i)
    used=[False]*len(segs); lines=[]
    for s_i in range(len(segs)):
        if used[s_i]: continue
        used[s_i]=True; a,b=segs[s_i]; line=[a,b]
        for direction in (0,1):
            while True:
                end=line[-1] if direction==0 else line[0]
                nxt=None
                for c in adj[key(end)]:
                    if not used[c]: nxt=c; break
                if nxt is None: break
                used[nxt]=True; p,q=segs[nxt]
                newp = q if key(p)==key(end) else p
                if direction==0: line.append(newp)
                else: line.insert(0,newp)
        lines.append(line)
    return lines
def rdp(pts,eps):
    if len(pts)<3: return pts
    a=np.array(pts[0]); b=np.array(pts[-1]); d=b-a; n=np.hypot(*d)
    P=np.array(pts)
    if n==0: dist=np.hypot(*(P-a).T)
    else: dist=np.abs(d[0]*(a[1]-P[:,1])-d[1]*(a[0]-P[:,0]))/n
    i=int(np.argmax(dist))
    if dist[i]>eps: return rdp(pts[:i+1],eps)[:-1]+rdp(pts[i:],eps)
    return [pts[0],pts[-1]]
out=[]
for li,l in enumerate(levels):
    major = li%5==4
    for line in chain(march(l)):
        if len(line)<6: continue
        pts=rdp(line,0.9)
        closed = key(line[0])==key(line[-1])
        d='M'+' L'.join(f'{x:.0f} {y:.0f}' for x,y in pts)+(' Z' if closed else '')
        out.append(f'<path d="{d}" class="{"c-major" if major else "c-minor"}"/>')
sys.stdout.write('\n'.join(out))
