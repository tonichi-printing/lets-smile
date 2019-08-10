#!/bin/bash

folder=local;
dirlist=(`aws s3 ls lets-smile/$folder/ | sort | sort -R | head -n300 | tr -s ' ' | cut -d' ' -f4`)
for file in "${dirlist[@]}"
do
    aws s3 cp s3://lets-smile/$folder/$file $folder/$file
    echo $file
done
