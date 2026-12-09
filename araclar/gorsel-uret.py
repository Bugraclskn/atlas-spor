from PIL import Image, ImageDraw, ImageFont, ImageFilter
import math, random
F="/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"
def grad(w,h,c1,c2,diag=True):
    im=Image.new("RGB",(w,h)); px=im.load()
    for y in range(h):
        for x in range(w):
            t=((x/w)+(y/h))/2 if diag else y/h
            px[x,y]=tuple(int(c1[i]+(c2[i]-c1[i])*t) for i in range(3))
    return im
def stripes(d,w,h,col,alpha=0):
    for k in range(-h,w,46):
        d.line([(k,h),(k+h,0)],fill=col,width=14)
def hexc(s): s=s.lstrip('#'); return tuple(int(s[i:i+2],16) for i in (0,2,4))

# --- Antrenör portreleri (stilize) ---
trainers=[("ad","#0b1b2b","#1d4a7a","#c6f432","AD"),("ey","#3b1d5e","#7a3fb0","#ffd166","EY"),("mk","#0e3b2e","#1f8a6a","#c6f432","MK"),
          ("sb","#5b1f2a","#b8433f","#ffe08a","SB"),("cy","#1b2a49","#3d6fb6","#9be7ff","CY"),("ds","#3a2a10","#c98a2b","#fff1c1","DS")]
for key,a,b,acc,ini in trainers:
    W,H=600,720
    im=grad(W,H,hexc(a),hexc(b)); d=ImageDraw.Draw(im,"RGBA")
    for k in range(-H,W,46): d.line([(k,H),(k+H,0)],fill=hexc(acc)+(30,),width=12)
    d.ellipse([W*0.18,H*0.62,W*0.82,H*1.35],fill=(240,240,245,255))            # omuzlar
    d.rectangle([W*0.42,H*0.50,W*0.58,H*0.66],fill=(222,190,165,255))          # boyun
    d.ellipse([W*0.33,H*0.20,W*0.67,H*0.56],fill=(232,200,175,255))            # kafa
    d.pieslice([W*0.31,H*0.15,W*0.69,H*0.45],180,360,fill=(40,30,28,255))      # saç
    d.polygon([(W*0.30,H*0.74),(W*0.5,H*0.95),(W*0.70,H*0.74),(W*0.5,H*0.70)],fill=hexc(acc)+(255,))  # forma yaka
    f=ImageFont.truetype(F,64); d.text((34,H-96),ini,font=f,fill=hexc(acc)+(255,))
    im.save(f"trainer_{key}.jpg",quality=88)

# --- Salonlar ---
def hall(name,c1,c2,kind,n=3):
    for v in range(n):
        W,H=1200,800; im=grad(W,H,hexc(c1),hexc(c2),diag=False); d=ImageDraw.Draw(im,"RGBA")
        hz=int(H*(0.46+0.04*v))
        d.rectangle([0,hz,W,H],fill=(30,34,44,255))                                    # zemin
        for i in range(-12,13): d.line([(W/2+i*40,hz),(W/2+i*190,H)],fill=(255,255,255,28),width=2)
        for j in range(1,8): y=hz+(H-hz)*(j/8)**1.6; d.line([(0,y),(W,y)],fill=(255,255,255,26),width=2)
        d.rectangle([0,0,W,hz],fill=hexc(c1)+(255,))
        for k in range(8): d.rectangle([k*160+20,40,k*160+120,hz-40],outline=(255,255,255,40),width=3)   # pencereler
        random.seed(v+len(name))
        if kind=="rack":
            for i in range(5):
                x=120+i*210+v*30; d.rectangle([x,hz-170,x+14,hz+60],fill=(190,200,215,255)); d.rectangle([x+110,hz-170,x+124,hz+60],fill=(190,200,215,255)); d.rectangle([x,hz-170,x+124,hz-155],fill=(190,200,215,255))
                d.rectangle([x-20,hz-120,x+144,hz-110],fill=(40,40,48,255)); d.ellipse([x-34,hz-150,x-6,hz-80],fill=(20,20,26,255)); d.ellipse([x+130,hz-150,x+158,hz-80],fill=(20,20,26,255))
            for i in range(6): d.ellipse([90+i*180,H-170+v*8,150+i*180,H-110+v*8],fill=(198,244,50,255))
        elif kind=="studio":
            d.rectangle([60,60,W-60,hz-20],fill=(255,255,255,40),outline=(255,255,255,120),width=4)
            for i in range(7):
                x=140+i*150; d.rounded_rectangle([x,H-250+v*10,x+110,H-200+v*10],18,fill=hexc("#c6f432")+(230,)) if i%2==0 else d.rounded_rectangle([x,H-250+v*10,x+110,H-200+v*10],18,fill=(150,200,255,230))
            d.ellipse([W-330,hz-180,W-150,hz],fill=(255,255,255,40))
        elif kind=="bike":
            for i in range(6):
                cx=150+i*185; cy=hz+60+v*10; d.ellipse([cx-50,cy-50,cx+50,cy+50],outline=(230,230,240,255),width=10); d.ellipse([cx-8,cy-8,cx+8,cy+8],fill=hexc("#c6f432")+(255,))
                d.line([(cx,cy),(cx+40,cy-110)],fill=(230,230,240,255),width=10); d.line([(cx+40,cy-110),(cx+90,cy-110)],fill=hexc("#c6f432")+(255,),width=10)
            d.rectangle([W/2-260,50,W/2+260,200],fill=(0,0,0,170))
            for i in range(9): d.rectangle([W/2-230+i*52,150-random.randint(20,90),W/2-195+i*52,170],fill=hexc("#c6f432")+(255,))
        else:
            d.rectangle([80,hz+30,W-80,H-30],outline=(255,255,255,210),width=6); d.line([(W/2,hz+30),(W/2,H-30)],fill=(255,255,255,210),width=6)
            d.ellipse([W/2-90,hz+90,W/2+90,H-90],outline=(255,255,255,210),width=6)
            d.rectangle([W-120,hz-150,W-100,hz+20],fill=(210,210,220,255)); d.rectangle([W-210,hz-150,W-100,hz-90],outline=(255,255,255,255),width=6,fill=(255,255,255,60))
        im=im.filter(ImageFilter.GaussianBlur(0.6)); im.save(f"hall_{name}_{v}.jpg",quality=85)
hall("ana","#12263b","#1d3a58","rack"); hall("studyo","#2b1d45","#4a3578","studio"); hall("spin","#0b2f2a","#145a50","bike"); hall("cok","#2a2f12","#556b1a","court")

# --- Program görselleri ---
progs=[("kilo","#0b1b2b","#1d4a7a","#c6f432"),("kas","#3b1d1d","#a33d3d","#ffd166"),("rehab","#0e3b2e","#1f8a6a","#c6f432"),
       ("hiit","#4a1d0b","#e0651f","#fff1a8"),("pilates","#2b1d45","#7a5cc9","#ffd9f0"),("yoga","#143040","#2f7f9b","#d8f5a2"),
       ("spin","#0b2f2a","#1d8a76","#c6f432"),("circuit","#1b2a49","#3d6fb6","#c6f432")]
for key,a,b,acc in progs:
    W,H=900,675; im=grad(W,H,hexc(a),hexc(b)); d=ImageDraw.Draw(im,"RGBA")
    for k in range(-H,W,60): d.line([(k,H),(k+H,0)],fill=hexc(acc)+(26,),width=16)
    cx,cy=W*0.5,H*0.52
    for r,al in ((250,40),(190,70),(130,110)): d.ellipse([cx-r,cy-r,cx+r,cy+r],outline=hexc(acc)+(al,),width=10)
    if key in("kas","kilo","circuit","hiit"):
        d.rectangle([cx-190,cy-12,cx+190,cy+12],fill=hexc(acc)+(255,)); 
        for dx in (-190,190): d.rounded_rectangle([cx+dx-22,cy-70,cx+dx+22,cy+70],10,fill=(245,245,250,255)); d.rounded_rectangle([cx+dx+(-52 if dx<0 else 22),cy-48,cx+dx+(-22 if dx<0 else 52),cy+48],8,fill=hexc(acc)+(255,))
    elif key in("pilates","yoga","rehab"):
        d.rounded_rectangle([cx-250,cy+90,cx+250,cy+130],20,fill=hexc(acc)+(255,)); d.ellipse([cx-40,cy-170,cx+40,cy-90],fill=(245,245,250,255)); d.polygon([(cx,cy-80),(cx-120,cy+90),(cx+120,cy+90)],fill=(245,245,250,235))
    else:
        d.ellipse([cx-150,cy-110,cx+30,cy+70],outline=(245,245,250,255),width=14); d.ellipse([cx+30,cy-110,cx+210,cy+70],outline=(245,245,250,255),width=14); d.line([(cx-60,cy-20),(cx+50,cy-90),(cx+120,cy-20)],fill=hexc(acc)+(255,),width=14)
    im.save(f"program_{key}.jpg",quality=86)
print("ok")
