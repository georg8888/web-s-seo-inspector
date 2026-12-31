from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
import xml.etree.ElementTree as ET
import hashlib

root = Path(__file__).resolve().parent
plugin = root / 'plugin'
version = ET.parse(plugin / 'seoinspector.xml').getroot().findtext('version')
dist = root / 'dist'
dist.mkdir(exist_ok=True)
output = dist / f'plg_console_seoinspector_{version}_joomla6.zip'
with ZipFile(output, 'w', ZIP_DEFLATED) as archive:
    for path in sorted(plugin.rglob('*')):
        if path.is_file():
            archive.write(path, path.relative_to(plugin).as_posix())
with ZipFile(output) as archive:
    assert archive.testzip() is None
    assert 'seoinspector.xml' in archive.namelist()
print(output.name, hashlib.sha256(output.read_bytes()).hexdigest())
