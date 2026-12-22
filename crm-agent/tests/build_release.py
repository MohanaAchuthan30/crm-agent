"""Build the exact runtime-only GitHub release asset."""
from pathlib import Path
import argparse, re, zipfile, hashlib
root=Path(__file__).resolve().parent.parent
parser=argparse.ArgumentParser()
parser.add_argument('--verify-tag',required=True)
parser.add_argument('--output')
args=parser.parse_args()
tag=args.verify_tag
assert re.fullmatch(r'v(?:0|[1-9][0-9]{0,5})\.(?:0|[1-9][0-9]{0,5})\.(?:0|[1-9][0-9]{0,5})',tag),'Stable vX.Y.Z tag required'
version=tag[1:]
header=(root/'crm-agent.php').read_text()
assert re.search(r'^ \* Version: '+re.escape(version)+r'\s*$',header,re.M),'Plugin header must match tag'
assert f"const CRMA_VERSION = '{version}';" in header,'Runtime version must match tag'
for source in ('workspace.php','frontend.php'):
    code=(root/source).read_text()
    assert not re.search(r'v?1\.\d+\.\d+',code),f'Hardcoded runtime version in {source}'
print('Validated tag',tag)
if args.output:
    output=Path(args.output);output.mkdir(parents=True,exist_ok=True)
    target=output/f'crm-agent-{tag}-standalone.zip'
    with zipfile.ZipFile(target,'w',zipfile.ZIP_DEFLATED) as z:
        for f in sorted(root.rglob('*')):
            if f.is_file() and ((f.parent==root and f.suffix=='.php') or (f.parent==root/'assets' and f.suffix in {'.css','.js'})):
                assert not f.is_symlink(),f
                z.write(f,'crm-agent/'+str(f.relative_to(root)))
    with zipfile.ZipFile(target) as z:
        assert z.testzip() is None and 'crm-agent/crm-agent.php' in z.namelist()
        assert all(n.endswith(('.php','.js','.css')) and '/tests/' not in n for n in z.namelist())
    assert target.stat().st_size<=6000000,'Release exceeds updater limit'
    print(target,hashlib.sha256(target.read_bytes()).hexdigest())
